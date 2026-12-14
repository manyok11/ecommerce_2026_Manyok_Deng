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
