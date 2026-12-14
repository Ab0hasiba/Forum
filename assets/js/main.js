// The PHP app signs in with a password. Clear Supabase's confirmation fragment.
const verification = new URLSearchParams(location.hash.slice(1));
if (verification.has('access_token') || verification.has('error_description')) {
    history.replaceState(null, '', location.pathname + location.search);
    const notice = document.createElement('p');
    notice.className = 'alert alert-light border';
    notice.setAttribute('role', 'status');
    notice.textContent = verification.has('access_token')
        ? 'Email verified. Sign in with your password to continue.'
        : 'This verification link could not be used. Try signing in or request a new link.';
    document.querySelector('main').prepend(notice);
}

const slides = document.querySelectorAll('article');
const dots = document.querySelectorAll('.dot');
let index = 0;

function showSlide(next) {
    index = (next + slides.length) % slides.length;
    slides.forEach((slide, i) => {
        slide.hidden = i !== index;
        dots[i].setAttribute('aria-pressed', i === index);
    });
}

dots.forEach((button, i) => button.onclick = () => showSlide(i));
document.querySelectorAll('.arrow').forEach((button, i) => {
    button.onclick = () => showSlide(index + (i ? 1 : -1));
});

// A new query supersedes the pending one. Only replace the results grid.
let pending, timer, category = 'All', lastGrid = document.querySelector('.grid')?.innerHTML.trim();
function notice(text) {
    $('#feedback').remove();
    if (text) $('<p id="feedback" role="status" class="alert alert-light border">').text(text).prependTo('main');
}
function searchEvents(background = false) {
    $('.grid').attr('aria-busy','true');
    pending = $.ajax({
        url: location.pathname, dataType: 'json',
        data: {ajax: 'search', q: $('.search input').val().trim(), category}
    }).done(result => {
        if (background && result.html.trim() === lastGrid) return;
        lastGrid = result.html.trim();
        $('.grid').html(result.html);
        $('#empty').prop('hidden',result.count > 0);
        if (!background) notice('');
    }).fail((xhr,status) => {
        if (!background && status !== 'abort') notice('Search failed. Change the search to retry.');
    }).always(() => $('.grid').removeAttr('aria-busy'));
}
$('.search input').on('input', () => {
    clearTimeout(timer);
    pending?.abort();
    timer = setTimeout(searchEvents,250);
});
$('[data-category]').on('click',function() {
    category = this.dataset.category;
    $('[data-category]').attr('aria-pressed','false');
    $(this).attr('aria-pressed','true');
    clearTimeout(timer);
    pending?.abort();
    searchEvents();
});
$(document).on('click','.print',() => window.print());
$(document).on('change','input[name=cover]',function() {
    const file = this.files[0];
    const preview = $('#preview');
    if (!preview.data('initial')) preview.data('initial',preview.attr('src') || 'none');
    if (preview.data('blob')) URL.revokeObjectURL(preview.data('blob'));
    const src = file ? URL.createObjectURL(file) : preview.data('initial');
    if (file) preview.data('blob',src);
    preview.prop('hidden',src==='none').attr('src',src==='none'?null:src);
});
let busy = false;
$(document).on('submit','form',async function(event) {
    const action = this.elements.namedItem('action')?.value;
    if (this.classList.contains('confirm') && !window.confirm(this.querySelector('button').textContent + '?')) {
        event.preventDefault();
        return;
    }
    if (!['book','cancel','mark'].includes(action)) return;
    event.preventDefault();
    if (busy) return;
    busy = true;
    const data = $(this).serializeArray();
    const button = event.originalEvent.submitter;
    if (button?.name) data.push({name:button.name,value:button.value});
    $('main button').prop('disabled',true);
    try {
        const result = await $.ajax({url:location.href,method:'POST',data,dataType:'json'});
        const html = await $.get(result.next);
        const page = new DOMParser().parseFromString(html,'text/html');
        const content = page.querySelector('main');
        if (!content) throw new Error('Page unavailable');
        $('main').replaceWith(content);
        history.replaceState(null,'',result.next);
        notice(result.message);
        if (action !== 'mark') window.scrollTo(0,0);
    } catch {
        notice('Could not verify the change. Reload before trying again.');
    } finally {
        busy = false;
        $('main button').prop('disabled',false);
    }
});
async function refreshSeats(manual) {
    const button = document.querySelector('#refresh-seats');
    if (!button || busy || button.disabled || document.hidden) return;
    button.disabled = true;
    try {
        const data = await $.getJSON(location.pathname,{ajax:'seats',id:button.dataset.id});
        if (!button.isConnected || busy) return;
        const changed = data.open !== (button.dataset.open==='1') ||
            (data.remaining>0) !== (Number(button.dataset.remaining)>0);
        if (changed) {
            const html = await $.get(location.href);
            const panel = new DOMParser().parseFromString(html,'text/html').querySelector('.detail');
            if (panel && button.isConnected && !busy) $('.detail').replaceWith(panel);
            $('#refresh-seats').prop('hidden',false);
        } else {
            $('#seats').text(data.remaining+' of '+data.capacity+' seats available');
        }
        if (manual) notice('Availability updated.');
    } catch {
        if (manual) notice('Availability unavailable. Try again shortly.');
    } finally {
        if (!busy) button.disabled = false;
    }
}
$('#refresh-seats').prop('hidden',false);
$(document).on('click','#refresh-seats',() => refreshSeats(true));
setInterval(() => refreshSeats(false),30000);

// Keep the event form intact until PHP confirms that the event was saved.
const editor = document.querySelector('.editor form');
if (editor) {
    const cover = editor.elements.namedItem('cover');
    const button = editor.querySelector('button.primary');
    const feedback = document.querySelector('#save-feedback');
    const meter = document.querySelector('#cover-progress');
    const status = document.querySelector('#save-status');
    function showStatus(message, error = false) {
        feedback.hidden = !message;
        feedback.classList.toggle('error',error);
        status.textContent = message;
        if (error) meter.hidden = true;
    }
    function coverError(file) {
        if (!file) return '';
        if (file.size > 1048576) return 'This image exceeds 1 MB. Choose a smaller JPEG or PNG.';
        if (!file.size || (file.type && !['image/jpeg','image/png'].includes(file.type)))
            return 'Select a valid JPEG or PNG image.';
        return '';
    }
    cover.addEventListener('change', () => {
        const file = cover.files[0];
        const error = coverError(file);
        meter.hidden = true;
        showStatus(error || (file ? 'Cover ready. Save the event to upload it.' : ''),!!error);
        const remove = editor.elements.namedItem('remove_cover');
        if (file && remove) remove.checked = false;
    });
    document.querySelector('#preview').addEventListener('error',function() {
        this.hidden = true;
        if (cover.files.length && !button.disabled && !coverError(cover.files[0]))
            showStatus('Select a valid JPEG or PNG image.',true);
    });
    editor.addEventListener('submit', event => {
        event.preventDefault();
        if (button.disabled) return;
        const file = cover.files[0];
        const error = coverError(file);
        if (error) return showStatus(error,true);
        const body = new FormData(editor);
        const controls = [...editor.elements].filter(el => !el.disabled);
        controls.forEach(el => el.disabled = true);
        button.textContent = file ? 'Uploading…' : 'Saving…';
        meter.hidden = !file;
        meter.value = 0;
        showStatus(file ? 'Uploading cover · 0%' : 'Saving event…');
        const request = new XMLHttpRequest();
        const uncertain = 'Save could not be confirmed. Check the dashboard in a new tab before retrying.';
        function fail(message) {
            controls.forEach(el => el.disabled = false);
            button.textContent = 'Save event';
            showStatus(message,true);
        }
        if (file) {
            request.upload.onprogress = e => {
                if (!e.lengthComputable) {
                    meter.removeAttribute('value');
                    showStatus('Uploading cover…');
                    return;
                }
                meter.value = Math.floor(100 * e.loaded / e.total);
                showStatus('Uploading cover · ' + meter.value + '%');
            };
            request.upload.onload = () => {
                meter.value = 100;
                button.textContent = 'Saving…';
                showStatus('Cover uploaded · 100% — Saving event…');
            };
        }
        request.open('POST',location.href);
        request.setRequestHeader('X-Requested-With','XMLHttpRequest');
        request.responseType = 'json';
        request.timeout = 60000;
        request.onerror = request.onabort = request.ontimeout = () => fail(uncertain);
        request.onload = () => {
            const result = request.response;
            if (request.status === 413) return fail('Choose a smaller cover, up to 1 MB.');
            if (request.status !== 200 || result?.next !== '?p=admin')
                return fail(result?.error || uncertain);
            showStatus(result.message);
            button.textContent = 'Opening dashboard…';
            location.assign(result.next);
        };
        request.send(body);
    });
    window.addEventListener('pageshow',event => {
        if (event.persisted && button.disabled) location.reload();
    });
}


// Keep a returning attendee's open Discover tab current without clearing filters.
if (document.querySelector('.search input')) {
    function updateListings() {
        if (!document.hidden && pending?.readyState !== 1) searchEvents(true);
    }
    document.addEventListener('visibilitychange',updateListings);
    window.addEventListener('pageshow', e => { if (e.persisted) updateListings(); });
    setInterval(updateListings,30000);
}
