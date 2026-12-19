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
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', enhanceAdmin);
  else enhanceAdmin();
})();
