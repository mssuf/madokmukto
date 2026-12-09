(() => {
 'use strict';
 const toggle = document.querySelector('.menu-toggle');
 const nav = document.querySelector('.main-nav');
 if (toggle && nav) {
   toggle.addEventListener('click', () => {
     const opened = nav.classList.toggle('open');
     toggle.setAttribute('aria-expanded', opened ? 'true' : 'false');
     toggle.textContent = opened ? '×' : '☰';
   });
   nav.querySelectorAll('a').forEach(link => link.addEventListener('click', () => {
     nav.classList.remove('open');
     toggle.setAttribute('aria-expanded', 'false');
     toggle.textContent = '☰';
   }));
 }
 const progress = document.querySelector('.reading-progress span');
 const topButton = document.querySelector('.back-to-top');
 let ticking = false;
 const updateScrollUI = () => {
   const doc = document.documentElement;
   const max = doc.scrollHeight - doc.clientHeight;
   const ratio = max > 0 ? Math.min(1, Math.max(0, window.scrollY / max)) : 0;
   if (progress) progress.style.transform = 'scaleX(' + ratio + ')';
   if (topButton) topButton.classList.toggle('visible', window.scrollY > 480);
   ticking = false;
 };
 window.addEventListener('scroll', () => {
   if (!ticking) {
     window.requestAnimationFrame(updateScrollUI);
     ticking = true;
   }
 }, {passive:true});
 updateScrollUI();
 if (topButton) topButton.addEventListener('click', () => window.scrollTo({top:0,behavior:'smooth'}));
})();