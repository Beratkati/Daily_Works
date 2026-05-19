document.addEventListener('DOMContentLoaded', () => {
  const roleSelect = document.querySelector('#role');
  const companyField = document.querySelector('#company-field');

  if (roleSelect && companyField) {
    const toggleCompany = () => {
      companyField.style.display = roleSelect.value === 'agency' ? 'block' : 'none';
    };
    roleSelect.addEventListener('change', toggleCompany);
    toggleCompany();
  }

  const deleteButtons = document.querySelectorAll('[data-confirm]');
  deleteButtons.forEach((btn) => {
    btn.addEventListener('click', (e) => {
      if (!window.confirm(btn.getAttribute('data-confirm'))) {
        e.preventDefault();
      }
    });
  });

  const durationSelect = document.querySelector('#job_duration');
  const durationCustom = document.querySelector('#job_duration_custom');
  if (durationSelect && durationCustom) {
    const toggleCustom = () => {
      const show = durationSelect.value === '__custom__';
      durationCustom.style.display = show ? 'block' : 'none';
      durationCustom.required = show;
    };
    durationSelect.addEventListener('change', toggleCustom);
    toggleCustom();
  }
});
