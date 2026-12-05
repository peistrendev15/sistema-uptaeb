const drawerEl = document.getElementById('productoDrawer');
const btnAbrir = document.getElementById('btnAbrirNuevo');
const selectCat = document.getElementById('selectCategoria');
const camposSuplemento = document.querySelectorAll('.campo-suplemento');
const camposRopaMaterial = document.querySelectorAll('.campo-ropa-material');
const productImageDropzone = document.getElementById('productImageDropzone');
const productImageInput = document.getElementById('productImageInput');
const productImagePreview = document.getElementById('productImagePreview');
const productImagePlaceholder = document.getElementById('productImagePlaceholder');
const productImageFilename = document.getElementById('productImageFilename');
const btnResetProductImage = document.getElementById('btnResetProductImage');

const productoOffcanvas = drawerEl ? new bootstrap.Offcanvas(drawerEl) : null;
const abrirInicial = drawerEl?.dataset.openInitial === 'true';
const imagenActualUrl = productImageDropzone?.dataset.imageUrl || '';
const imagenActualNombre = productImageDropzone?.dataset.imageName || '';
let productImageObjectUrl = null;

function actualizarCamposCategoria() {
    if (!selectCat) return;
    const opcion = selectCat.options[selectCat.selectedIndex];
    const nombreCat = opcion ? (opcion.dataset.nombre || '') : '';
    const esSuplemento = nombreCat.includes('suplement');
    const esRopaOMaterial = nombreCat.includes('ropa') || nombreCat.includes('material') || nombreCat.includes('equipo');

    camposSuplemento.forEach(el => el.classList.toggle('d-none', !esSuplemento));
    camposRopaMaterial.forEach(el => el.classList.toggle('d-none', !esRopaOMaterial));
}

function actualizarVistaPreviaImagen(file) {
    const tiposPermitidos = ['image/jpeg', 'image/png', 'image/webp'];
    if (!tiposPermitidos.includes(file.type)) {
        Swal.fire({ icon: 'warning', title: 'Formato no permitido', text: 'Selecciona una imagen JPG, PNG o WEBP.' });
        return false;
    }
    if (file.size > 2 * 1024 * 1024) {
        Swal.fire({ icon: 'warning', title: 'Imagen demasiado grande', text: 'La imagen no puede superar los 2 MB.' });
        return false;
    }

    if (productImageObjectUrl) {
        URL.revokeObjectURL(productImageObjectUrl);
    }
    productImageObjectUrl = URL.createObjectURL(file);
    productImagePreview.src = productImageObjectUrl;
    productImagePreview.classList.remove('d-none');
    productImagePlaceholder.classList.add('d-none');
    productImageFilename.textContent = file.name;
    btnResetProductImage.classList.remove('d-none');
    return true;
}

btnAbrir?.addEventListener('click', () => {
    actualizarCamposCategoria();
    productoOffcanvas?.show();
});

selectCat?.addEventListener('change', actualizarCamposCategoria);

productImageInput?.addEventListener('change', () => {
    const file = productImageInput.files?.[0];
    if (file && !actualizarVistaPreviaImagen(file)) {
        productImageInput.value = '';
    }
});

productImageDropzone?.addEventListener('click', event => {
    if (event.target !== productImageInput) {
        productImageInput.click();
    }
});

productImageDropzone?.addEventListener('keydown', event => {
    if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        productImageInput.click();
    }
});

productImageDropzone?.addEventListener('dragover', event => {
    event.preventDefault();
    productImageDropzone.classList.add('is-dragging');
});

productImageDropzone?.addEventListener('dragleave', event => {
    event.preventDefault();
    if (!productImageDropzone.contains(event.relatedTarget)) {
        productImageDropzone.classList.remove('is-dragging');
    }
});

productImageDropzone?.addEventListener('drop', event => {
    event.preventDefault();
    productImageDropzone.classList.remove('is-dragging');
    const file = event.dataTransfer?.files?.[0];
    if (!file || !actualizarVistaPreviaImagen(file)) return;

    const transfer = new DataTransfer();
    transfer.items.add(file);
    productImageInput.files = transfer.files;
});

btnResetProductImage?.addEventListener('click', () => {
    productImageInput.value = '';
    if (productImageObjectUrl) {
        URL.revokeObjectURL(productImageObjectUrl);
        productImageObjectUrl = null;
    }

    if (imagenActualUrl) {
        productImagePreview.src = imagenActualUrl;
        productImagePreview.classList.remove('d-none');
        productImagePlaceholder.classList.add('d-none');
        productImageFilename.textContent = `Imagen actual: ${imagenActualNombre}`;
    } else {
        productImagePreview.removeAttribute('src');
        productImagePreview.classList.add('d-none');
        productImagePlaceholder.classList.remove('d-none');
        productImageFilename.textContent = 'No se ha seleccionado una imagen.';
    }
    btnResetProductImage.classList.add('d-none');
});

document.addEventListener('DOMContentLoaded', () => {
    actualizarCamposCategoria();
    if (abrirInicial) {
        productoOffcanvas?.show();
    }
});
