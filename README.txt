# Forum • Conference & Workshop Registration Platform

## Try the demo

Use PHP 8.2+ with sessions. From the extracted conference_platform folder run

    php -S localhost:8000

Open http://localhost:8000/ in your browser. On Windows with XAMPP use C:\xampp\php\php.exe in place of php. For production, restrict web access to index.php and assets/. Keep database scripts and README.txt private.

Demo accounts share the password ForumDemo1.

- admin@forum.test can manage events, attendance and reports.
- attendee@forum.test can book a seat and view or cancel registrations.

Demo changes last for one PHP session. Sign out and switch roles in the same browser to review a booking. The past Product Research Studio workshop includes one registration for attendance practice. Demo accounts and data stay local to this session. Use sample details.

## Connect Supabase

1. Open the intended project in the Supabase dashboard. The defaults in include/DatabaseClass.php point to shbrhgzqtfomannmlxue with its publishable key. Override SUPABASE_URL and SUPABASE_PUBLISHABLE_KEY together to use a different project. Enable the PHP curl extension. The app uses only a publishable key and user access tokens.
2. In SQL Editor run database/conference_platform.sql once in a project with the five table names available. The transaction creates profiles, events, event_covers, registrations and attendance. It creates attendee profiles for existing Auth users and installs a trigger for new users. Direct table access is restricted. The forum_data, forum_change, forum_save and forum_cover RPCs enforce user access. The optional final INSERT provides seven example events dated relative to installation.
3. Enable Email sign-in and confirmation in Authentication. Set the Site URL to your app URL. To use a separate preview, add its exact URL to Redirect URLs and set FORUM_SITE_URL to that same address in the PHP server environment. Supabase's built-in mailer restricts delivery to project team addresses. Configure custom SMTP for external signups.
4. Set FORUM_MODE to supabase in the PHP server environment and restart PHP. In Windows PowerShell run

       $env:FORUM_MODE = 'supabase'
       C:\xampp\php\php.exe -S localhost:8000

   On Linux or macOS run

       FORUM_MODE=supabase php -S localhost:8000

   For Apache set SetEnv FORUM_MODE supabase in the virtual host and restart Apache. Verify the demo notice disappears. The database stores absolute times and PHP displays Africa/Cairo by default. Set FORUM_TIMEZONE to another IANA timezone if needed.
5. Create an account, verify the email and copy its user UUID from Authentication → Users. In SQL Editor replace the placeholder below with that UUID and execute

       update public.profiles set role='admin' where id='REPLACE_WITH_USER_UUID';

6. Sign in as the administrator. Open Dashboard → Add event. Choose Published to list it. Create a separate attendee login to test registration. The live app uses Supabase Auth accounts, independent of demo logins.

## Operating notes

- The first three live or upcoming published events appear in the featured carousel. Upload a cover or choose from six bundled photos.
- Register before the start time. Confirmations are printable from My registrations. Cancel before the start to release a seat. The database locks the event row while checking capacity.
- Delete unused events from Edit. For events with booking history, change the status to Cancelled to preserve records.
- Discover shows published events until their end time. Registration closes at the start. The event grid refreshes every 30 seconds while visible and when returning to the tab.
- Use Dashboard → Attendees & report to mark attendance after the event starts. Attendance percentage uses all confirmed registrations as the denominator. Print reports or save as PDF from the browser.
- The front controller is index.php. The controller folder validates requests, models/ handles data and views/ renders pages. Bootstrap CSS, DM Sans and images are bundled. JavaScript handles filtering, the carousel and printing.
- Photo sources are listed below in file order, starting with 0.jpg.

https://images.unsplash.com/photo-1540575467063-178a50c2df87
https://images.unsplash.com/photo-1517245386807-bb43f82c33c4
https://images.unsplash.com/photo-1511578314322-379afb476865
https://images.unsplash.com/photo-1542744173-8e7e53415bb0
https://images.unsplash.com/photo-1552664730-d307ca884978
https://images.unsplash.com/photo-1516321318423-f06f85e504b3


The original deployment is already configured. Only run the SQL on a new Supabase project. Use the local demo for testing without live data.

DM Sans font license
Copyright 2014 The DM Sans Project Authors (https://github.com/googlefonts/dm-fonts)

This Font Software is licensed under the SIL Open Font License, Version 1.1.
This license is copied below, and is also available with a FAQ at:
https://scripts.sil.org/OFL


-----------------------------------------------------------
SIL OPEN FONT LICENSE Version 1.1 - 26 February 2007
-----------------------------------------------------------

PREAMBLE
The goals of the Open Font License (OFL) are to stimulate worldwide
development of collaborative font projects, to support the font creation
efforts of academic and linguistic communities, and to provide a free and
open framework in which fonts may be shared and improved in partnership
with others.

The OFL allows the licensed fonts to be used, studied, modified and
redistributed freely as long as they are not sold by themselves. The
fonts, including any derivative works, can be bundled, embedded, 
redistributed and/or sold with any software provided that any reserved
names are not used by derivative works. The fonts and derivatives,
however, cannot be released under any other type of license. The
requirement for fonts to remain under this license does not apply
to any document created using the fonts or their derivatives.

DEFINITIONS
"Font Software" refers to the set of files released by the Copyright
Holder(s) under this license and clearly marked as such. This may
include source files, build scripts and documentation.

"Reserved Font Name" refers to any names specified as such after the
copyright statement(s).

"Original Version" refers to the collection of Font Software components as
distributed by the Copyright Holder(s).

"Modified Version" refers to any derivative made by adding to, deleting,
or substituting -- in part or in whole -- any of the components of the
Original Version, by changing formats or by porting the Font Software to a
new environment.

"Author" refers to any designer, engineer, programmer, technical
writer or other person who contributed to the Font Software.

PERMISSION & CONDITIONS
Permission is hereby granted, free of charge, to any person obtaining
a copy of the Font Software, to use, study, copy, merge, embed, modify,
redistribute, and sell modified and unmodified copies of the Font
Software, subject to the following conditions:

1) Neither the Font Software nor any of its individual components,
in Original or Modified Versions, may be sold by itself.

2) Original or Modified Versions of the Font Software may be bundled,
redistributed and/or sold with any software, provided that each copy
contains the above copyright notice and this license. These can be
included either as stand-alone text files, human-readable headers or
in the appropriate machine-readable metadata fields within text or
binary files as long as those fields can be easily viewed by the user.

3) No Modified Version of the Font Software may use the Reserved Font
Name(s) unless explicit written permission is granted by the corresponding
Copyright Holder. This restriction only applies to the primary font name as
presented to the users.

4) The name(s) of the Copyright Holder(s) or the Author(s) of the Font
Software shall not be used to promote, endorse or advertise any
Modified Version, except to acknowledge the contribution(s) of the
Copyright Holder(s) and the Author(s) or with their explicit written
permission.

5) The Font Software, modified or unmodified, in part or in whole,
must be distributed entirely under this license, and must not be
distributed under any other license. The requirement for fonts to
remain under this license does not apply to any document created
using the Font Software.

TERMINATION
This license becomes null and void if any of the above conditions are
not met.

DISCLAIMER
THE FONT SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND,
EXPRESS OR IMPLIED, INCLUDING BUT NOT LIMITED TO ANY WARRANTIES OF
MERCHANTABILITY, FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT
OF COPYRIGHT, PATENT, TRADEMARK, OR OTHER RIGHT. IN NO EVENT SHALL THE
COPYRIGHT HOLDER BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER LIABILITY,
INCLUDING ANY GENERAL, SPECIAL, INDIRECT, INCIDENTAL, OR CONSEQUENTIAL
DAMAGES, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING
FROM, OUT OF THE USE OR INABILITY TO USE THE FONT SOFTWARE OR FROM
OTHER DEALINGS IN THE FONT SOFTWARE.

## SW302 practical checks

The hosted project already has the cover upgrade. For an older Forum installation with the original four tables, run only the block between COVER UPGRADE START and COVER UPGRADE END in database/conference_platform.sql. New installations use the full script.

1. Sign in as admin. Add or edit a workshop. Choose a JPEG or PNG up to 1 MiB (1,048,576 bytes), at most 4096 pixels per side. Save and reopen it. Use the removal checkbox to restore a preset. Demo images live in the PHP session. Connected images live in event_covers, with the event ID as the primary key. PHP must allow file uploads with a post size above 1 MiB.
2. Open Developer Tools > Network > Fetch/XHR. Search for an event or choose Workshops. Inspect the JSON sent back by ?ajax=search. Open a detail page and press Refresh availability to see ?ajax=seats. It also checks every 30 seconds on a visible event detail page.
3. Book, cancel and mark attendance. jQuery sends the form by POST, reads the next URL from JSON and requests the new main section without reloading the document. Normal form submissions still work without JavaScript.
4. The Vercel build runs the same front controller under api/index.php with the serverless session adapter enabled. Deployment settings and secrets are kept outside the classroom ZIP. Do not upload the entire ZIP as a public directory.

Event editor
Selecting a JPEG or PNG shows a local preview. Save event starts the multipart upload.
The progress bar measures bytes transferred. At 100%, wait for the database save and
dashboard confirmation. Validation errors appear next to Save without clearing the
form. If the connection drops, verify the dashboard before retrying to avoid duplicates.
