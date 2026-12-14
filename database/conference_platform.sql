begin;
create table public.profiles (
 id uuid primary key references auth.users,
 name text not null, email text not null, phone text,
 role text not null default 'attendee' check(role in ('admin','attendee'))
);
create table public.events (
 id bigint generated always as identity primary key,
 title text not null check(length(trim(title)) between 1 and 140),
 description text not null check(trim(description)<>''),
 category text not null check(category in ('Conference','Workshop','Seminar')),
 location text not null check(trim(location)<>''),
 starts timestamptz not null, ends timestamptz not null check(ends>starts),
 capacity int not null check(capacity>0),
 image int not null check(image between 0 and 5),
 status text not null check(status in ('Draft','Published','Cancelled')),
 created_by uuid references public.profiles
);
create table public.registrations (
 id bigint generated always as identity primary key,
 event_id bigint not null references public.events,
 user_id uuid not null references public.profiles,
 code uuid unique not null default gen_random_uuid(),
 active boolean not null default true, registered_at timestamptz default now(),
 unique(event_id,user_id)
);
create table public.attendance (
 registration_id bigint primary key references public.registrations,
 mark text not null check(mark in ('Present','Absent')),
 marked_by uuid not null references public.profiles, marked_at timestamptz default now()
);
alter table public.profiles enable row level security;
alter table public.events enable row level security;
alter table public.registrations enable row level security;
alter table public.attendance enable row level security;
-- Deny direct access. Only scoped functions below can read or change these tables.
revoke all on public.profiles, public.events, public.registrations, public.attendance from public, anon, authenticated;

create function public.forum_profile() returns trigger language plpgsql security definer set search_path='' as $$
begin
 insert into public.profiles(id,name,email,phone)
 values(new.id,coalesce(new.raw_user_meta_data->>'name','Member'),coalesce(new.email,''),new.raw_user_meta_data->>'phone')
 on conflict(id) do update set email=excluded.email;
 return new;
end $$;
create trigger forum_signup after insert or update of email on auth.users
 for each row execute function public.forum_profile();
insert into public.profiles(id,name,email,phone)
 select id,coalesce(raw_user_meta_data->>'name','Member'),coalesce(email,''),raw_user_meta_data->>'phone' from auth.users;

create function public.forum_data() returns jsonb language sql stable security definer set search_path=public,pg_temp as $$
 with me as (select * from profiles where id=auth.uid()),
 bookings as (
 select r.*,p.name,p.email,p.phone,a.mark from registrations r
 join profiles p on p.id=r.user_id left join attendance a on a.registration_id=r.id
 where r.user_id=auth.uid() or (select role from me)='admin'
 ),
 listings as (
 select e.*, (select count(*) from registrations r where r.event_id=e.id and active) as booked
 from events e where e.status='Published' or (select role from me)='admin'
 or e.id in (select event_id from bookings)
 )
 select jsonb_build_object('user',(select to_jsonb(me) from me),
 'events',coalesce((select jsonb_agg(listings order by starts) from listings),'[]'),
 'bookings',coalesce((select jsonb_agg(bookings) from bookings),'[]'))
$$;

create function public.forum_change(action text, eid bigint, payload jsonb)
returns void language plpgsql security definer set search_path=public,pg_temp as $$
declare
 actor uuid := auth.uid();
 is_admin boolean;
 current_event events;
 used int;
begin
 select role='admin' into is_admin from profiles where id=actor;
 if is_admin is null then raise exception 'Sign in required'; end if;
 if eid<>0 or action<>'save' then
   -- Serialize all seat changes and capacity edits for the same event.
   select * into strict current_event from events where id=eid for update;
   select count(*) into used from registrations where event_id=eid and active;
 end if;
 if action in ('book','cancel') and not is_admin then
   if current_event.starts<=clock_timestamp() then raise exception 'Event has started'; end if;
   if action='cancel' then
     update registrations set active=false where event_id=eid and user_id=actor and active;
     if not found then raise exception 'Registration unavailable'; end if;
   else
     if current_event.status<>'Published' or used>=current_event.capacity then
       raise exception 'Registration closed or full';
     end if;
     insert into registrations(event_id,user_id) values(eid,actor)
       on conflict(event_id,user_id) do update set active=true,code=gen_random_uuid(),registered_at=now()
       where not registrations.active;
     if not found then raise exception 'Already registered'; end if;
   end if;
 elsif not is_admin then raise exception 'Admin access required';
 elsif action='delete' then
   if exists(select from registrations where event_id=eid) then raise exception 'Cancel events with registration history'; end if;
   delete from events where id=eid;
 elsif action='mark' then
   if current_event.starts>now() or current_event.status<>'Published' then raise exception 'Attendance opens at the event start'; end if;
   insert into attendance(registration_id,mark,marked_by)
   select id,payload->>'mark',actor from registrations where event_id=eid and active and id=(payload->>'rid')::bigint
   on conflict(registration_id) do update set mark=excluded.mark, marked_by=actor, marked_at=now();
   if not found then raise exception 'Registration unavailable'; end if;
 elsif action='save' then
   if eid=0 then
     insert into events(title,description,category,location,starts,ends,capacity,image,status,created_by)
     values(payload->>'title',payload->>'description',payload->>'category',payload->>'location',
       (payload->>'starts')::timestamptz,(payload->>'ends')::timestamptz,(payload->>'capacity')::int,
       (payload->>'image')::int,payload->>'status',actor);
   else
     if used>(payload->>'capacity')::int or (used>0 and payload->>'status'='Draft') then
       raise exception 'Keep enough seats and publish or cancel this event';
     end if;
     if used>0 and current_event.starts<=now() and (payload->>'starts')::timestamptz>now() then
       raise exception 'Cannot reopen a started event';
     end if;
     update events set title=payload->>'title',description=payload->>'description',
       category=payload->>'category',location=payload->>'location',starts=(payload->>'starts')::timestamptz,
       ends=(payload->>'ends')::timestamptz,capacity=(payload->>'capacity')::int,
       image=(payload->>'image')::int,status=payload->>'status' where id=eid;
   end if;
 else raise exception 'Unknown operation';
 end if;
end $$;
revoke all on function public.forum_profile(), public.forum_change(text,bigint,jsonb),public.forum_data() from public,anon,authenticated;
grant execute on function public.forum_data() to anon,authenticated;
grant execute on function public.forum_change(text,bigint,jsonb) to authenticated;
commit;

-- COVER UPGRADE START
begin;
alter table public.events add column if not exists cover_version uuid;
create table if not exists public.event_covers (
 event_id bigint primary key references public.events(id) on delete cascade,
 image_data bytea not null check(octet_length(image_data) between 12 and 1048576)
);
alter table public.event_covers enable row level security;
revoke all on public.event_covers from public,anon,authenticated;

create or replace function public.forum_save(eid bigint,payload jsonb)
returns void language plpgsql security definer set search_path=public,pg_temp as $$
declare
 target bigint := eid;
 img bytea;
begin
 if not exists(select 1 from profiles where id=auth.uid() and role='admin') then
   raise exception 'Admin access required';
 end if;
 perform public.forum_change('save',eid,payload - 'cover');
 if eid=0 then target := currval(pg_get_serial_sequence('public.events','id')); end if;
 if payload ? 'cover' then
   if payload->>'cover' is null then
     delete from event_covers where event_id=target;
     update events set cover_version=null where id=target;
   else
     img := decode(payload->>'cover','base64');
     if left(encode(img,'hex'),6)<>'ffd8ff' and left(encode(img,'hex'),16)<>'89504e470d0a1a0a' then
       raise exception 'Invalid cover';
     end if;
     insert into event_covers(event_id,image_data) values(target,img)
       on conflict(event_id) do update set image_data=excluded.image_data;
     update events set cover_version=gen_random_uuid() where id=target;
   end if;
 end if;
end $$;

create or replace function public.forum_cover(eid bigint)
returns jsonb language sql stable security definer set search_path=public,pg_temp as $$
 select jsonb_build_object('cover',encode(c.image_data,'base64'))
 from event_covers c join events e on e.id=c.event_id
 where e.id=eid and (e.status='Published'
 or exists(select 1 from profiles where id=auth.uid() and role='admin')
 or exists(select 1 from registrations where user_id=auth.uid() and event_id=eid))
$$;
revoke all on function public.forum_save(bigint,jsonb),public.forum_cover(bigint) from public,anon,authenticated;
grant execute on function public.forum_save(bigint,jsonb) to authenticated;
grant execute on function public.forum_cover(bigint) to anon,authenticated;
notify pgrst, 'reload schema';
commit;
-- COVER UPGRADE END

-- Optional sample events. Skip this section for an empty installation.
insert into public.events(title,category,location,image,capacity,description,status,starts,ends) values
('Future of Tech Summit','Conference','Grand Egyptian Museum, Giza',0,250,'Meet engineers, founders and researchers for a day of talks about AI, clean energy and the next generation of digital products. Join the afternoon panel and meet the speakers afterward.','Published',(date_trunc('day',now() at time zone 'UTC') + interval '8 days 10 hours') at time zone 'UTC',((date_trunc('day',now() at time zone 'UTC') + interval '8 days 10 hours') at time zone 'UTC')+interval '3 hours'),
('Design Thinking Lab','Workshop','The GrEEK Campus, Cairo',4,36,'Work in small teams to turn customer interviews into sketches and a testable prototype. Bring a laptop and a problem you want to solve.','Published',(date_trunc('day',now() at time zone 'UTC') + interval '12 days 10 hours') at time zone 'UTC',((date_trunc('day',now() at time zone 'UTC') + interval '12 days 10 hours') at time zone 'UTC')+interval '3 hours'),
('Global Business Forum','Conference','Cairo International Convention Centre',2,180,'Explore new markets with regional business leaders through keynote talks, founder interviews and a networking lunch.','Published',(date_trunc('day',now() at time zone 'UTC') + interval '16 days 10 hours') at time zone 'UTC',((date_trunc('day',now() at time zone 'UTC') + interval '16 days 10 hours') at time zone 'UTC')+interval '3 hours'),
('AI in Everyday Work','Seminar','AUC, New Cairo',1,60,'See how teams use AI to organize research and automate routine work. Discuss privacy, review and practical limits.','Published',(date_trunc('day',now() at time zone 'UTC') + interval '20 days 10 hours') at time zone 'UTC',((date_trunc('day',now() at time zone 'UTC') + interval '20 days 10 hours') at time zone 'UTC')+interval '3 hours'),
('Leading Creative Teams','Seminar','Bibliotheca Alexandrina, Alexandria',3,50,'Practice feedback conversations and learn how to run project reviews across disciplines.','Published',(date_trunc('day',now() at time zone 'UTC') + interval '24 days 10 hours') at time zone 'UTC',((date_trunc('day',now() at time zone 'UTC') + interval '24 days 10 hours') at time zone 'UTC')+interval '3 hours'),
('Hands-on Web Development','Workshop','Creativa, Giza',5,25,'Build a responsive page and connect it to a web API. Bring your laptop and a code editor.','Published',(date_trunc('day',now() at time zone 'UTC') + interval '29 days 10 hours') at time zone 'UTC',((date_trunc('day',now() at time zone 'UTC') + interval '29 days 10 hours') at time zone 'UTC')+interval '3 hours'),
('Product Research Studio','Workshop','The GrEEK Campus, Cairo',1,25,'Plan a research sprint and practice user interviews.','Published',(date_trunc('day',now() at time zone 'UTC') + interval '-2 days 10 hours') at time zone 'UTC',((date_trunc('day',now() at time zone 'UTC') + interval '-2 days 10 hours') at time zone 'UTC')+interval '3 hours');
