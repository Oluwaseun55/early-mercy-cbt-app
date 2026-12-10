{{-- Narrows the Subject drop-down to the subjects the chosen class offers (set on "Subjects offered by each class").
     Needs: $classes (SchoolClass models loaded with their subjects).
     Expects a class <select id="exam-class">, a subject <select id="exam-subject">, a checkbox <input id="exam-show-all-subjects">
     and a <small id="exam-subject-hint">. Nothing is ever blocked: tick "Show all subjects" to pick any subject. --}}
<script>
(function () {
  // class id => list of subject ids that class offers
  var offered = @json($classes->mapWithKeys(fn ($c) => [$c->id => $c->subjects->pluck('id')->values()]));
  var cls = document.getElementById('exam-class');
  var sub = document.getElementById('exam-subject');
  var all = document.getElementById('exam-show-all-subjects');
  var hint = document.getElementById('exam-subject-hint');
  if (!cls || !sub || !all || !hint) return;

  function apply() {
    var allowed = (offered[cls.value] || []).map(Number);
    var showAll = all.checked || !cls.value || allowed.length === 0;
    for (var i = 0; i < sub.options.length; i++) {
      var o = sub.options[i];
      if (!o.value) continue;                                   // keep the "Subject" placeholder
      // defaultSelected: on the edit page the exam's current subject always stays available
      var ok = showAll || allowed.indexOf(Number(o.value)) !== -1 || o.defaultSelected;
      o.hidden = !ok;
      o.disabled = !ok;
    }
    var chosen = sub.options[sub.selectedIndex];
    if (chosen && chosen.disabled) sub.value = '';              // chosen subject no longer fits the class
    if (!cls.value) hint.textContent = 'Choose the class first: only its subjects will be listed.';
    else if (allowed.length === 0) hint.textContent = 'This class has no subjects ticked yet, so all subjects are listed. The one you pick is added to the class automatically.';
    else if (all.checked) hint.textContent = 'Showing all subjects. The one you pick is added to the class automatically.';
    else hint.textContent = 'Showing the ' + allowed.length + ' subjects this class offers.';
  }

  cls.addEventListener('change', apply);
  all.addEventListener('change', apply);
  apply();
})();
</script>
