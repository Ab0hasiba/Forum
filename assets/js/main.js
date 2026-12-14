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

const search = document.querySelector('.search input');
const categories = document.querySelectorAll('[data-category]');
let category = 'All';

function filterEvents() {
    const query = search.value.trim().toLowerCase();
    let count = 0;
    document.querySelectorAll('.event').forEach(card => {
        const matches = category === 'All' || card.dataset.type === category;
        card.hidden = !matches || !card.textContent.toLowerCase().includes(query);
        if (!card.hidden) count++;
    });
    document.querySelector('#empty').hidden = count > 0;
}
categories.forEach(button => button.onclick = () => {
    category = button.dataset.category;
    categories.forEach(item => item.setAttribute('aria-pressed', item === button));
    filterEvents();
});
if (search) search.oninput = filterEvents;
document.querySelectorAll('.print').forEach(button => button.onclick = () => window.print());
document.querySelectorAll('.confirm').forEach(form => {
    form.onsubmit = () => window.confirm(form.querySelector('button').textContent + '?');
});
