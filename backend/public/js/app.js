(function () {
  var apiBaseInput = document.getElementById('apiBase');
  var reloadBtn = document.getElementById('reloadBtn');
  var form = document.getElementById('productForm');
  var formTitle = document.getElementById('formTitle');
  var submitBtn = document.getElementById('submitBtn');
  var cancelBtn = document.getElementById('cancelBtn');
  var messageEl = document.getElementById('message');
  var tbody = document.getElementById('productsBody');

  var idInput = document.getElementById('productId');
  var nombreInput = document.getElementById('nombre');
  var descripcionInput = document.getElementById('descripcion');
  var precioInput = document.getElementById('precio');

  var products = [];

  if (!apiBaseInput.value.trim()) {
    apiBaseInput.value = window.location.origin;
  }

  function getApiBase() {
    var value = apiBaseInput.value.trim().replace(/\/+$/, '');
    return value || window.location.origin;
  }

  function showMessage(text, type) {
    messageEl.textContent = text;
    messageEl.className = 'message ' + (type || 'success');
  }

  function hideMessage() {
    messageEl.textContent = '';
    messageEl.className = 'message hidden';
  }

  function formatArs(value) {
    var num = Number(value);
    if (isNaN(num)) return value;
    return num.toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  function formatUsd(value) {
    var num = Number(value);
    if (isNaN(num)) return value;
    return num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  function escapeHtml(text) {
    return String(text)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function setLoading() {
    tbody.innerHTML = '<tr><td colspan="6" class="empty-cell">Cargando...</td></tr>';
  }

  function setEmpty() {
    tbody.innerHTML = '<tr><td colspan="6" class="empty-cell">No hay productos cargados.</td></tr>';
  }

  async function request(path, options) {
    var url = getApiBase() + path;
    var response;
    try {
      response = await fetch(url, options);
    } catch (err) {
      throw new Error('No se pudo conectar con la API. Verificá que el backend esté corriendo en ' + getApiBase());
    }

    if (response.status === 204) {
      return null;
    }

    var payload = null;
    var contentType = response.headers.get('Content-Type') || '';
    if (contentType.indexOf('application/json') !== -1) {
      payload = await response.json();
    } else {
      var text = await response.text();
      try {
        payload = JSON.parse(text);
      } catch (e) {
        payload = { error: text || 'Respuesta inválida del servidor' };
      }
    }

    if (!response.ok) {
      var msg = (payload && payload.error) ? payload.error : 'Error en la solicitud';
      if (payload && payload.details) {
        if (typeof payload.details === 'object') {
          var details = Object.keys(payload.details).map(function (k) {
            return k + ': ' + payload.details[k];
          }).join(' | ');
          if (details) msg += ' - ' + details;
        }
      }
      throw new Error(msg);
    }

    return payload;
  }

  function renderProducts() {
    if (!products.length) {
      setEmpty();
      return;
    }

    tbody.innerHTML = products.map(function (p) {
      return (
        '<tr>' +
          '<td>' + escapeHtml(p.id) + '</td>' +
          '<td>' + escapeHtml(p.nombre) + '</td>' +
          '<td>' + escapeHtml(p.descripcion) + '</td>' +
          '<td>$ ' + escapeHtml(formatArs(p.precio)) + '</td>' +
          '<td>US$ ' + escapeHtml(formatUsd(p.precio_usd)) + '</td>' +
          '<td class="col-actions">' +
            '<button type="button" class="btn btn-edit" data-action="edit" data-id="' + escapeHtml(p.id) + '">EDITAR</button>' +
            '<button type="button" class="btn btn-delete" data-action="delete" data-id="' + escapeHtml(p.id) + '">ELIMINAR</button>' +
          '</td>' +
        '</tr>'
      );
    }).join('');
  }

  async function loadProducts() {
    setLoading();
    try {
      var payload = await request('/productos', { method: 'GET' });
      products = (payload && payload.data) ? payload.data : [];
      renderProducts();
    } catch (err) {
      products = [];
      setEmpty();
      showMessage(err.message, 'error');
    }
  }

  function resetForm() {
    form.reset();
    idInput.value = '';
    formTitle.textContent = 'AGREGAR PRODUCTO';
    submitBtn.textContent = 'AGREGAR';
    cancelBtn.classList.add('hidden');
  }

  function startEdit(id) {
    var product = products.find(function (p) { return String(p.id) === String(id); });
    if (!product) {
      showMessage('Producto no encontrado en la lista actual. Recargá el listado.', 'error');
      return;
    }
    idInput.value = product.id;
    nombreInput.value = product.nombre;
    descripcionInput.value = product.descripcion;
    precioInput.value = product.precio;
    formTitle.textContent = 'EDITAR PRODUCTO #' + product.id;
    submitBtn.textContent = 'GUARDAR';
    cancelBtn.classList.remove('hidden');
    hideMessage();
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  async function deleteProduct(id) {
    var confirmed = window.confirm('¿Eliminar el producto #' + id + '?');
    if (!confirmed) return;

    try {
      await request('/productos/' + encodeURIComponent(id), { method: 'DELETE' });
      showMessage('Producto eliminado correctamente.', 'success');
      if (String(idInput.value) === String(id)) {
        resetForm();
      }
      await loadProducts();
    } catch (err) {
      showMessage(err.message, 'error');
    }
  }

  form.addEventListener('submit', async function (e) {
    e.preventDefault();
    hideMessage();

    var nombre = nombreInput.value.trim();
    var descripcion = descripcionInput.value.trim();
    var precio = precioInput.value;

    if (!nombre || !descripcion || precio === '') {
      showMessage('Completá todos los campos.', 'error');
      return;
    }

    var precioNum = Number(precio);
    if (isNaN(precioNum) || precioNum <= 0) {
      showMessage('El precio debe ser un número mayor a 0.', 'error');
      return;
    }

    var payload = {
      nombre: nombre,
      descripcion: descripcion,
      precio: Math.round(precioNum * 100) / 100
    };

    var id = idInput.value;
    var isEdit = !!id;

    submitBtn.disabled = true;
    submitBtn.textContent = isEdit ? 'GUARDANDO...' : 'AGREGANDO...';

    try {
      if (isEdit) {
        await request('/productos/' + encodeURIComponent(id), {
          method: 'PUT',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload)
        });
        showMessage('Producto actualizado correctamente.', 'success');
      } else {
        await request('/productos', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload)
        });
        showMessage('Producto creado correctamente.', 'success');
      }

      resetForm();
      await loadProducts();
    } catch (err) {
      showMessage(err.message, 'error');
    } finally {
      submitBtn.disabled = false;
      submitBtn.textContent = idInput.value ? 'GUARDAR' : 'AGREGAR';
    }
  });

  cancelBtn.addEventListener('click', function () {
    resetForm();
    hideMessage();
  });

  reloadBtn.addEventListener('click', function () {
    hideMessage();
    loadProducts();
  });

  tbody.addEventListener('click', function (e) {
    var btn = e.target.closest('button[data-action]');
    if (!btn) return;
    var action = btn.getAttribute('data-action');
    var id = btn.getAttribute('data-id');
    if (action === 'edit') {
      startEdit(id);
    } else if (action === 'delete') {
      deleteProduct(id);
    }
  });

  loadProducts();
})();
