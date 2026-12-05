<?php

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

if (!class_exists('Database')) {
    foreach ([__DIR__ . '/../config/dataBase.php', __DIR__ . '/../config/Database.php', __DIR__ . '/../config/conexion.php'] as $dbFile) {
        if (file_exists($dbFile)) {
            require_once $dbFile;
            break;
        }
    }
}

if (!class_exists('ProductoModel')) {
    foreach ([__DIR__ . '/../model/productoModel.php', __DIR__ . '/../model/ProductoModel.php'] as $modelFile) {
        if (file_exists($modelFile)) {
            require_once $modelFile;
            break;
        }
    }
}

class ProductoController
{
    private ProductoModel $model;
    private string $rutaImagenes;

    public function __construct(?PDO $db = null)
    {
        $conexion = $db ?? Database::getConnection();
        $this->model = new ProductoModel($conexion);
        $this->rutaImagenes = __DIR__ . '/../assets/img/productos/';
    }

    public function index(array $feedback = []): void
    {
        $idCategoria = isset($_GET['categoria']) && $_GET['categoria'] !== '' ? (int) $_GET['categoria'] : null;
        $buscar = $_GET['buscar'] ?? '';
        $editarId = isset($_GET['editar']) ? (int) $_GET['editar'] : 0;

        $categorias = $this->model->listarCategorias();
        $productos = $this->model->listar($idCategoria, $buscar);
        $productoEditar = $editarId > 0 ? $this->model->obtenerPorId($editarId) : null;
        $alerta = $feedback;

        require __DIR__ . '/../view/productos.php';
    }

    public function store(array $post, array $files = []): array
    {
        $errores = $this->validar($post);
        if (!empty($errores)) {
            return ['tipo' => 'danger', 'mensajes' => $errores];
        }

        $post['imagen'] = null;
        $post['estado'] = 1;

        if (!empty($files['imagen']['name'])) {
            $subida = $this->guardarImagen($files['imagen']);
            if (!$subida['ok']) {
                return ['tipo' => 'danger', 'mensajes' => [$subida['error']]];
            }
            $post['imagen'] = $subida['archivo'];
        }

        try {
            $guardado = $this->model->crear($post);
        } catch (Throwable $e) {
            $this->borrarImagen($post['imagen']);
            throw $e;
        }

        if ($guardado) {
            return ['tipo' => 'success', 'mensajes' => ['Producto creado y vinculado a su categoría correctamente.']];
        }

        $this->borrarImagen($post['imagen']);
        return ['tipo' => 'danger', 'mensajes' => ['No se pudo guardar el producto en la base de datos.']];
    }

    public function update(int $id, array $post, array $files = []): array
    {
        $actual = $this->model->obtenerPorId($id);
        if ($id <= 0 || !$actual) {
            return ['tipo' => 'danger', 'mensajes' => ['El producto que intentas editar no existe.']];
        }

        $errores = $this->validar($post, $id);
        if (!empty($errores)) {
            return ['tipo' => 'danger', 'mensajes' => $errores];
        }

        $post['imagen'] = $actual['imagen'] ?? null;
        $post['estado'] = $actual['estado'] ?? 1;
        $imagenAnterior = $actual['imagen'] ?? null;
        $imagenNueva = null;

        if (!empty($files['imagen']['name'])) {
            $subida = $this->guardarImagen($files['imagen']);
            if (!$subida['ok']) {
                return ['tipo' => 'danger', 'mensajes' => [$subida['error']]];
            }
            $imagenNueva = $subida['archivo'];
            $post['imagen'] = $subida['archivo'];
        }

        try {
            $actualizado = $this->model->actualizar($id, $post);
        } catch (Throwable $e) {
            $this->borrarImagen($imagenNueva);
            throw $e;
        }

        if ($actualizado) {
            if ($imagenNueva !== null) {
                $this->borrarImagen($imagenAnterior);
            }
            return ['tipo' => 'success', 'mensajes' => ['Producto actualizado correctamente.']];
        }

        $this->borrarImagen($imagenNueva);
        return ['tipo' => 'danger', 'mensajes' => ['No se pudo actualizar el producto.']];
    }

    public function destroy(int $id): array
    {
        $actual = $this->model->obtenerPorId($id);
        if ($id <= 0 || !$actual) {
            return ['tipo' => 'danger', 'mensajes' => ['El producto no existe o ya fue eliminado.']];
        }

        if ($this->model->eliminar($id)) {
            $this->borrarImagen($actual['imagen'] ?? null);
            return ['tipo' => 'success', 'mensajes' => ['Producto eliminado del catálogo.']];
        }

        return ['tipo' => 'danger', 'mensajes' => ['No se pudo eliminar el producto.']];
    }

    private function validar(array $data, ?int $excluirId = null): array
    {
        $errores = [];
        $idCat = (int) ($data['id_categoria'] ?? 0);

        if ($idCat <= 0 || !$this->model->obtenerCategoriaPorId($idCat)) {
            $errores[] = 'Selecciona una categoría válida (Suplementos, Ropa Deportiva o Materiales de Entrenamiento).';
        }

        $codigo = trim($data['codigo'] ?? '');
        if ($codigo === '') {
            $errores[] = 'El código / SKU es obligatorio.';
        } elseif ($this->model->existeCodigo($codigo, $excluirId)) {
            $errores[] = 'Ese código ya está registrado en otro producto.';
        }

        if (trim($data['nombre'] ?? '') === '') {
            $errores[] = 'El nombre del producto es obligatorio.';
        }

        if (!isset($data['precio_venta']) || !is_numeric($data['precio_venta']) || (float) $data['precio_venta'] <= 0) {
            $errores[] = 'El precio de venta debe ser mayor a 0.';
        }

        if (!isset($data['stock']) || filter_var($data['stock'], FILTER_VALIDATE_INT) === false || (int) $data['stock'] < 0) {
            $errores[] = 'El stock debe ser un número entero igual o mayor a 0.';
        }

        return $errores;
    }

    private function guardarImagen(array $archivo): array
    {
        if (!empty($archivo['error']) && $archivo['error'] !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Error al recibir el archivo en el servidor.'];
        }

        $mapaMime = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];

        $mime = null;
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $archivo['tmp_name']);
            finfo_close($finfo);
        } elseif (function_exists('mime_content_type')) {
            $mime = mime_content_type($archivo['tmp_name']);
        }

        if (!$mime || !isset($mapaMime[$mime])) {
            return ['ok' => false, 'error' => 'Solo se permiten imágenes JPG, PNG o WEBP.'];
        }

        if ($archivo['size'] > 2 * 1024 * 1024) {
            return ['ok' => false, 'error' => 'La imagen no puede superar los 2 MB.'];
        }

        if (!is_dir($this->rutaImagenes)) {
            mkdir($this->rutaImagenes, 0755, true);
        }

        $nombre = uniqid('prod_', true) . '.' . $mapaMime[$mime];

        if (!move_uploaded_file($archivo['tmp_name'], $this->rutaImagenes . $nombre)) {
            return ['ok' => false, 'error' => 'Error al subir el archivo de imagen.'];
        }

        return ['ok' => true, 'archivo' => $nombre];
    }

    private function borrarImagen(?string $nombre): void
    {
        if ($nombre && file_exists($this->rutaImagenes . $nombre)) {
            unlink($this->rutaImagenes . $nombre);
        }
    }
}

// Despacho de rutas cuando se accede mediante index.php?action=producto*
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user'])) {
    header('Location: index.php?action=login');
    exit;
}

$productoController = new ProductoController(Database::getConnection());
$productoAction = $_GET['action'] ?? $_POST['action'] ?? 'productos';
$productoId = isset($_GET['id']) ? (int) $_GET['id'] : (int) ($_POST['id'] ?? 0);
$feedback = [];

if ($productoAction === 'producto_store' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $feedback = $productoController->store($_POST, $_FILES);
} elseif ($productoAction === 'producto_update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $feedback = $productoController->update($productoId, $_POST, $_FILES);
} elseif ($productoAction === 'producto_destroy' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $feedback = $productoController->destroy($productoId);
}

$productoController->index($feedback);