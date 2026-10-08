<?php /* Browser-side typing filters. Mark an input with data-allow="letters" or data-allow="digits". */ ?>
<script>
(function () {
  var rules = {
    letters: /[^\p{L}\p{M} ]/gu,   // letters + spaces only
    digits:  /[^0-9]/g             // 0-9 only
  };
  document.querySelectorAll('input[data-allow]').forEach(function (el) {
    var rule = rules[el.getAttribute('data-allow')];
    if (!rule) return;
    function clean() {
      var cleaned = el.value.replace(rule, '');
      if (cleaned !== el.value) el.value = cleaned;   // typing or pasting blocked characters removes them instantly
    }
    el.addEventListener('input', clean);
    el.addEventListener('blur', clean);
    clean();
  });
})();
</script>
