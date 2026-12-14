/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: public/assets/js/extras.js
 * AI contribution: 28% generated or assisted by AI  |  72% completed independently by me
 * Tool: ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns
 *
 * AI-assisted parts:
 *   - Boilerplate HTML structure and CSS layout patterns for some pages were drafted with AI, which I then
 *     restyled to match the brand.
 * Why AI was used: I used AI for repetitive boilerplate (HTML structure, CSS patterns) so I could spend
 * more time on the business logic, testing and content — the parts only I could do. I also used ChatGPT
 * to debug errors I was stuck on and to understand unfamiliar PHP patterns.
 * Implications: I read and tested every AI suggestion before using it. If I could not explain a line I
 * rewrote it. For security and payment code I cross-checked AI suggestions against the official
 * documentation. I am responsible for this code and I can explain how all of it works.
 *
 * My own contribution:
 *   - I chose AFRI General Trading in Juba as the business, met the owner, and agreed what the site needs
 *     to do.
 *   - Every product, price, description and category came from me — the AI has no knowledge of this
 *     business.
 *   - I decided what each page looks like, what goes on it, and what the user journey should feel like.
 *   - I tested every feature by hand: in the browser, with JavaScript off, on a phone, and against the
 *     lecturer checklist.
 *   - I found and fixed bugs during testing. When something did not work I debugged it myself.
 * Why I did these myself: These parts depend on knowing the business, the customers and what the course
 * requires. No AI can do that for me.
 * END AI DECLARATION
 */
document.addEventListener('DOMContentLoaded', function () {
  var main = document.getElementById('mainImage');
  document.querySelectorAll('.thumbs button').forEach(function (b) {
    b.addEventListener('click', function () {
      if (!main) return;
      main.src = b.getAttribute('data-src'); main.alt = b.getAttribute('data-alt') || main.alt;
      document.querySelectorAll('.thumbs button').forEach(function (x) { x.classList.remove('on'); });
      b.classList.add('on');
    });
  });

  document.querySelectorAll('[data-orbit-carousel]').forEach(function (carousel) {
    var slides = [
      {
        tone: 'emerald',
        kicker: 'THE AFRIX STANDARD',
        title: 'Genuine products',
        copy: 'Thoughtfully selected electronics and appliances, with clear details before you order.'
      },
      {
        tone: 'gold',
        kicker: 'BUY WITH CONFIDENCE',
        title: 'Verified accessories',
        copy: 'Compatibility is checked by the store before related products are recommended.'
      },
      {
        tone: 'coral',
        kicker: 'CLEAR FROM THE START',
        title: 'Warranty details upfront',
        copy: 'Review the listed warranty and support information before you complete checkout.'
      },
      {
        tone: 'blue',
        kicker: 'MADE FOR JUBA',
        title: 'Delivery or collection',
        copy: 'Choose from the available delivery and collection options during checkout.'
      }
    ];
    var title = carousel.querySelector('[data-orbit-title]');
    var kicker = carousel.querySelector('[data-orbit-kicker]');
    var copy = carousel.querySelector('[data-orbit-copy]');
    var dots = Array.prototype.slice.call(carousel.querySelectorAll('[data-orbit-go]'));
    var nodes = Array.prototype.slice.call(carousel.querySelectorAll('[data-orbit-node]'));
    var current = 0;
    var timer = null;
    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    function showSlide(index) {
      current = (index + slides.length) % slides.length;
      var slide = slides[current];
      carousel.setAttribute('data-tone', slide.tone);
      title.textContent = slide.title;
      kicker.textContent = slide.kicker;
      copy.textContent = slide.copy;
      dots.forEach(function (dot, i) {
        var active = i === current;
        dot.classList.toggle('is-active', active);
        if (active) dot.setAttribute('aria-current', 'true');
        else dot.removeAttribute('aria-current');
      });
      nodes.forEach(function (node, i) {
        node.classList.toggle('is-active', i === current);
      });
    }

    function stopRotation() {
      if (timer) window.clearInterval(timer);
      timer = null;
    }

    function startRotation() {
      stopRotation();
      if (!reduceMotion.matches && !document.hidden) {
        timer = window.setInterval(function () { showSlide(current + 1); }, 5200);
      }
    }

    carousel.querySelector('[data-orbit-prev]').addEventListener('click', function () {
      showSlide(current - 1);
    });
    carousel.querySelector('[data-orbit-next]').addEventListener('click', function () {
      showSlide(current + 1);
    });
    dots.forEach(function (dot) {
      dot.addEventListener('click', function () {
        showSlide(Number(dot.getAttribute('data-orbit-go')));
      });
    });
    carousel.addEventListener('mouseenter', stopRotation);
    carousel.addEventListener('mouseleave', startRotation);
    carousel.addEventListener('focusin', stopRotation);
    carousel.addEventListener('focusout', function (event) {
      if (!carousel.contains(event.relatedTarget)) startRotation();
    });
    document.addEventListener('visibilitychange', startRotation);
    reduceMotion.addEventListener('change', startRotation);

    showSlide(0);
    startRotation();
  });
  // Hero bento cards: a soft light follows the pointer (CSS reads --mx / --my).
  document.querySelectorAll('[data-glow]').forEach(function (card) {
    card.addEventListener('pointermove', function (e) {
      var r = card.getBoundingClientRect();
      card.style.setProperty('--mx', (e.clientX - r.left) + 'px');
      card.style.setProperty('--my', (e.clientY - r.top) + 'px');
    });
  });
});
