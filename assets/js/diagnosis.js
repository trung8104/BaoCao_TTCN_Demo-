(function () {
  "use strict";

  const form = document.getElementById("diagnosisForm");
  if (!form) return;

  const steps = Array.from(form.querySelectorAll("[data-step]"));
  const progressItems = Array.from(form.querySelectorAll("[data-progress-step]"));
  const partCheckboxes = Array.from(form.querySelectorAll('input[name="parts[]"]'));
  const symptomGroups = Array.from(form.querySelectorAll("[data-symptom-part]"));
  let currentStep = Number(form.dataset.startStep) || 1;

  function updateSymptomCount(group) {
    const count = group.querySelectorAll('input[name="symptoms[]"]:checked').length;
    const countLabel = group.querySelector("[data-symptom-count]");
    if (countLabel) countLabel.textContent = String(count);
  }

  function showStep(number) {
    currentStep = Math.max(1, Math.min(3, number));
    steps.forEach(function (step) {
      step.hidden = Number(step.dataset.step) !== currentStep;
    });
    progressItems.forEach(function (item) {
      const active = Number(item.dataset.progressStep) === currentStep;
      item.classList.toggle("is-active", active);
      if (active) item.setAttribute("aria-current", "step");
      else item.removeAttribute("aria-current");
    });
    if (currentStep === 2) updateSymptomGroups(false);
  }

  function updateSymptomGroups(clearUnselectedGroups) {
    const selectedParts = new Set(partCheckboxes.filter(function (checkbox) {
      return checkbox.checked;
    }).map(function (checkbox) {
      return checkbox.value;
    }));

    symptomGroups.forEach(function (group) {
      const visible = selectedParts.has(group.dataset.symptomPart);
      group.hidden = !visible;
      if (!visible && clearUnselectedGroups) {
        group.querySelectorAll('input[name="symptoms[]"]').forEach(function (checkbox) {
          checkbox.checked = false;
        });
      }
      updateSymptomCount(group);
    });
  }

  form.addEventListener("click", function (event) {
    const next = event.target.closest("[data-next]");
    const back = event.target.closest("[data-back]");
    if (next) {
      if (currentStep === 1 && !form.querySelector('input[name="parts[]"]:checked')) {
        window.alert("Hãy chọn ít nhất một bộ phận bị ảnh hưởng.");
        return;
      }
      if (currentStep === 2 && !form.querySelector('[data-symptom-part]:not([hidden]) input[name="symptoms[]"]:checked')) {
        window.alert("Hãy chọn ít nhất một dấu hiệu ở các bộ phận đã chọn.");
        return;
      }
      showStep(currentStep + 1);
    }
    if (back) showStep(currentStep - 1);
  });

  partCheckboxes.forEach(function (checkbox) {
    checkbox.addEventListener("change", function () {
      updateSymptomGroups(true);
    });
  });

  form.querySelectorAll('input[name="symptoms[]"]').forEach(function (checkbox) {
    checkbox.addEventListener("change", function () {
      const group = checkbox.closest("[data-symptom-part]");
      if (group) updateSymptomCount(group);
    });
  });

  updateSymptomGroups(false);
  showStep(currentStep);
})();
