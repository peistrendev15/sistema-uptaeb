<?php

class ProductoModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function listar(?int $idCategoria = null, string $buscar = ''): array
    {
        $sql = "SELECT p.*, c.nombre AS categoria_nombre
                FROM productos p
                INNER JOIN categorias c ON p.id_categoria = c.id_categoria
                WHERE 1=1";
        $params = [];

        if ($idCategoria !== null && $idCategoria > 0) {
            $sql .= " AND p.id_categoria = :id_categoria";
            $params[':id_categoria'] = $idCategoria;
        }

        if (trim($buscar) !== '') {
            $sql .= " AND (p.nombre LIKE :buscar OR p.codigo LIKE :buscar OR p.marca LIKE :buscar)";
            $params[':buscar'] = '%' . trim($buscar) . '%';
        }

        $sql .= " ORDER BY p.id_producto DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listarCategorias(): array
    {
        $sql = "SELECT id_categoria, nombre, descripcion FROM categorias WHERE estado = 1 ORDER BY id_categoria ASC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerCategoriaPorId(int $idCategoria): ?array
    {
        $sql = "SELECT id_categoria, nombre FROM categorias WHERE id_categoria = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $idCategoria]);
        $cat = $stmt->fetch(PDO::FETCH_ASSOC);
        return $cat ?: null;
    }

    public function obtenerPorId(int $id): ?array
    {
        $sql = "SELECT p.*, c.nombre AS categoria_nombre
                FROM productos p
                INNER JOIN categorias c ON p.id_categoria = c.id_categoria
                WHERE p.id_producto = :id
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $producto = $stmt->fetch(PDO::FETCH_ASSOC);
        return $producto ?: null;
    }

    public function existeCodigo(string $codigo, ?int $excluirId = null): bool
    {
        $sql = "SELECT COUNT(*) FROM productos WHERE UPPER(TRIM(codigo)) = :codigo";
        $params = [':codigo' => strtoupper(trim($codigo))];

        if ($excluirId !== null) {
            $sql .= " AND id_producto != :id";
            $params[':id'] = $excluirId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function crear(array $datos): bool
    {
        $sql = "INSERT INTO productos (
                    id_categoria, codigo, nombre, marca, descripcion,
                    talla, color, sabor, presentacion,
                    precio_compra, precio_venta, stock, stock_minimo, imagen, estado
                ) VALUES (
                    :id_categoria, :codigo, :nombre, :marca, :descripcion,
                    :talla, :color, :sabor, :presentacion,
                    :precio_compra, :precio_venta, :stock, :stock_minimo, :imagen, :estado
                )";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($this->mapearPorCategoria($datos, 1));
    }

    public function actualizar(int $id, array $datos): bool
    {
        $sql = "UPDATE productos SET
                    id_categoria  = :id_categoria,
                    codigo        = :codigo,
                    nombre        = :nombre,
                    marca         = :marca,
                    descripcion   = :descripcion,
                    talla         = :talla,
                    color         = :color,
                    sabor         = :sabor,
                    presentacion  = :presentacion,
                    precio_compra = :precio_compra,
                    precio_venta  = :precio_venta,
                    stock         = :stock,
                    stock_minimo  = :stock_minimo,
                    imagen        = :imagen,
                    estado        = :estado
                WHERE id_producto = :id";

        $params = $this->mapearPorCategoria($datos, 0);
        $params[':id'] = $id;

        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    public function eliminar(int $id): bool
    {
        $sql = "DELETE FROM productos WHERE id_producto = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    private function mapearPorCategoria(array $datos, int $estadoPorDefecto = 1): array
    {
        $idCategoria = (int) ($datos['id_categoria'] ?? 0);
        $categoria = $idCategoria > 0 ? $this->obtenerCategoriaPorId($idCategoria) : null;
        $nombreCat = strtolower($categoria['nombre'] ?? '');

        $esSuplemento = str_contains($nombreCat, 'suplement');
        $esRopa       = str_contains($nombreCat, 'ropa');
        $esMaterial   = str_contains($nombreCat, 'material') || str_contains($nombreCat, 'equipo');

        $talla        = ($esRopa || $esMaterial) ? $this->limpiar($datos['talla'] ?? '') : null;
        $color        = ($esRopa || $esMaterial) ? $this->limpiar($datos['color'] ?? '') : null;
        $sabor        = $esSuplemento ? $this->limpiar($datos['sabor'] ?? '') : null;
        $presentacion = $this->limpiar($datos['presentacion'] ?? '');

        $estado = array_key_exists('estado', $datos)
            ? ((int) $datos['estado'] === 1 ? 1 : 0)
            : $estadoPorDefecto;

        return [
            ':id_categoria'  => $idCategoria,
            ':codigo'        => strtoupper(trim((string) ($datos['codigo'] ?? ''))),
            ':nombre'        => trim((string) ($datos['nombre'] ?? '')),
            ':marca'         => $this->limpiar($datos['marca'] ?? ''),
            ':descripcion'   => $this->limpiar($datos['descripcion'] ?? ''),
            ':talla'         => $talla,
            ':color'         => $color,
            ':sabor'         => $sabor,
            ':presentacion'  => $presentacion,
            ':precio_compra' => (float) ($datos['precio_compra'] ?? 0),
            ':precio_venta'  => (float) ($datos['precio_venta'] ?? 0),
            ':stock'         => (int) ($datos['stock'] ?? 0),
            ':stock_minimo'  => (int) ($datos['stock_minimo'] ?? 5),
            ':imagen'        => $this->limpiar($datos['imagen'] ?? ''),
            ':estado'        => $estado,
        ];
    }

    private function limpiar(?string $valor): ?string
    {
        if ($valor === null) {
            return null;
        }
        $v = trim($valor);
        return $v === '' ? null : $v;
    }
}