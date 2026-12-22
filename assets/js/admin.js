(function () {
  function enhanceAdmin() {
    document.querySelectorAll('.bmw-admin table.widefat').forEach(function (table) {
      table.classList.add('table', 'align-middle');
      if (!table.closest('.table-responsive')) {
        var wrapper = document.createElement('div');
        wrapper.className = 'table-responsive';
        table.parentNode.insertBefore(wrapper, table);
        wrapper.appendChild(table);
      }
    });

    document.querySelectorAll('.bmw-admin .form-table input:not([type="checkbox"]):not([type="radio"]):not([type="file"]):not([type="color"]), .bmw-admin .form-table textarea').forEach(function (field) {
      field.classList.add('form-control');
    });
    document.querySelectorAll('.bmw-admin .form-table select').forEach(function (field) {
      field.classList.add('form-select');
    });

    document.querySelectorAll('.bmw-admin .button').forEach(function (button) {
      button.classList.add('btn');
      button.classList.add(button.classList.contains('button-primary') ? 'btn-primary' : 'btn-outline-secondary');
    });

    var selectAll = document.getElementById('bmw-select-all');
    if (selectAll) {
      var participantChecks = document.querySelectorAll('.bmw-participant-select');
      var updateSelectAll = function () {
        var checked = 0;
        participantChecks.forEach(function (box) { if (box.checked) checked++; });
        selectAll.checked = checked > 0 && checked === participantChecks.length;
        selectAll.indeterminate = checked > 0 && checked < participantChecks.length;
      };
      selectAll.addEventListener('change', function () {
        participantChecks.forEach(function (box) { box.checked = selectAll.checked; });
        selectAll.indeterminate = false;
      });
      participantChecks.forEach(function (box) { box.addEventListener('change', updateSelectAll); });
    }
    var bulkForm = document.getElementById('bmw-bulk-delete-form');
    if (bulkForm) bulkForm.addEventListener('submit', function (event) {
      if (!bulkForm.querySelector('.bmw-participant-select:checked')) {
        event.preventDefault();
        window.alert('Select at least one participant.');
      }
    });
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', enhanceAdmin);
  else enhanceAdmin();
})();
