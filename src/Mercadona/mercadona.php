<?php
// --- 1. CONFIGURACIÓN Y CONEXIÓN A BASE DE DATOS ---
$host = 'mysql';
$db = 'siga';
$user = 'ABC';
$password = 'ABCD';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

$sqlTabla = "CREATE TABLE IF NOT EXISTS mercadona (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    direccion VARCHAR(255) NOT NULL,
    localidad VARCHAR(120) NOT NULL,
    fecha_apertura DATE NULL,
    encargado VARCHAR(150) UNIQUE NOT NULL,
    telefono VARCHAR(20) NULL,
    ingreso_anual DECIMAL(12,2) UNSIGNED NOT NULL DEFAULT 0.00,
    direccion_localidad VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

try {
    $pdo = new PDO($dsn, $user, $password, $options);
    $pdo->exec($sqlTabla);
} catch (PDOException $error) {
    error_log($error->getMessage());
    http_response_code(500);
    die("Error de conexión o al crear la tabla 'mercadona'. Comprueba los datos de acceso.");
}

// --- 2. LÓGICA DEL CRUD ---
$mensaje = '';
$tipoMensaje = '';
$registroEditar = null;

// ELIMINAR (Delete)
if (isset($_GET['eliminar'])) {
    $id = filter_input(INPUT_GET, 'eliminar', FILTER_VALIDATE_INT);
    if ($id) {
        try {
            $stmt = $pdo->prepare("DELETE FROM mercadona WHERE id = ?");
            $stmt->execute([$id]);
            $mensaje = "Tienda eliminada correctamente.";
            $tipoMensaje = "success";
        } catch (PDOException $e) {
            $mensaje = "Error al eliminar: " . $e->getMessage();
            $tipoMensaje = "error";
        }
    }
}

// CARGAR PARA EDITAR (Read - Single)
if (isset($_GET['editar'])) {
    $id = filter_input(INPUT_GET, 'editar', FILTER_VALIDATE_INT);
    if ($id) {
        $stmt = $pdo->prepare("SELECT * FROM mercadona WHERE id = ?");
        $stmt->execute([$id]);
        $registroEditar = $stmt->fetch();
    }
}

// CREAR O ACTUALIZAR (Create & Update)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $direccion = trim($_POST['direccion'] ?? '');
    $localidad = trim($_POST['localidad'] ?? '');
    $fecha_apertura = !empty($_POST['fecha_apertura']) ? $_POST['fecha_apertura'] : null;
    $encargado = trim($_POST['encargado'] ?? '');
    $telefono = !empty($_POST['telefono']) ? trim($_POST['telefono']) : null;
    $ingreso_anual = $_POST['ingreso_anual'] !== '' ? max(0, (float)$_POST['ingreso_anual']) : 0.00;
    $direccion_localidad = trim($_POST['direccion_localidad'] ?? '');

    if ($direccion === '' || $localidad === '' || $encargado === '' || $direccion_localidad === '') {
        $mensaje = "Error: Los campos Dirección, Localidad, Dirección + Localidad y Encargado son obligatorios.";
        $tipoMensaje = "error";
    } else {
        try {
            if ($id) {
                $sql = "UPDATE mercadona 
                        SET direccion = ?, localidad = ?, fecha_apertura = ?, encargado = ?, telefono = ?, ingreso_anual = ?, direccion_localidad = ?
                        WHERE id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    $direccion, $localidad, $fecha_apertura, $encargado,
                    $telefono, $ingreso_anual, $direccion_localidad, $id
                ]);
                $mensaje = "Tienda #$id actualizada correctamente.";
            } else {
                $sql = "INSERT INTO mercadona (direccion, localidad, fecha_apertura, encargado, telefono, ingreso_anual, direccion_localidad)
                        VALUES (?, ?, ?, ?, ?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    $direccion, $localidad, $fecha_apertura, $encargado,
                    $telefono, $ingreso_anual, $direccion_localidad
                ]);
                $mensaje = "Tienda registrada correctamente.";
            }
            $tipoMensaje = "success";
            $registroEditar = null;
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $mensaje = "Error: El encargado '$encargado' ya está asignado a otra tienda.";
            } else {
                $mensaje = "Error en la base de datos: " . $e->getMessage();
            }
            $tipoMensaje = "error";
        }
    }
}

// LISTAR TODOS LOS REGISTROS (Read - All)
$tiendas = $pdo->query("SELECT * FROM mercadona ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Control · Mercadona</title>
    <style>
        :root {
            --bg-body: #0f172a;
            --bg-card: #1e293b;
            --bg-input: #0f172a;
            --border: #334155;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --accent: #38bdf8;
            --accent-hover: #0284c7;
            --warning: #f59e0b;
            --danger: #ef4444;
            --success-bg: rgba(16, 185, 129, 0.15);
            --success-text: #34d399;
            --error-bg: rgba(239, 68, 68, 0.15);
            --error-text: #f87171;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: var(--bg-body);
            color: var(--text-main);
            line-height: 1.5;
        }

        /* Cabecera superior */
        header {
            background-color: var(--bg-card);
            border-bottom: 1px solid var(--border);
            padding: 1.25rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        header h1 {
            font-size: 1.35rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: var(--text-main);
        }
        header span.badge {
            background: rgba(56, 189, 248, 0.15);
            color: var(--accent);
            padding: 0.35rem 0.85rem;
            border-radius: 999px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        /* Contenedor principal en 2 columnas */
        .layout {
            max-width: 1440px;
            margin: 2rem auto;
            padding: 0 1.5rem;
            display: grid;
            grid-template-columns: 370px 1fr;
            gap: 2rem;
            align-items: start;
        }

        @media (max-width: 1024px) {
            .layout { grid-template-columns: 1fr; }
        }

        /* Tarjetas */
        .card {
            background-color: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.3);
        }
        .card-sticky {
            position: sticky;
            top: 1.5rem;
        }
        .card h2 {
            font-size: 1.1rem;
            margin-bottom: 1.25rem;
            padding-bottom: 0.75rem;
            border-bottom: 1px solid var(--border);
            color: var(--accent);
        }

        /* Alertas */
        .alerta {
            max-width: 1440px;
            margin: 1.5rem auto 0;
            padding: 0.9rem 1.5rem;
            border-radius: 8px;
            font-size: 0.95rem;
            font-weight: 500;
        }
        .alerta-wrap { padding: 0 1.5rem; }
        .success { background: var(--success-bg); color: var(--success-text); border: 1px solid rgba(52, 211, 153, 0.3); }
        .error { background: var(--error-bg); color: var(--error-text); border: 1px solid rgba(248, 113, 113, 0.3); }

        /* Formulario apilado */
        form { display: flex; flex-direction: column; gap: 1rem; }
        label {
            display: flex;
            flex-direction: column;
            font-size: 0.82rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--text-muted);
        }
        input {
            margin-top: 0.4rem;
            padding: 0.65rem 0.85rem;
            background-color: var(--bg-input);
            border: 1px solid var(--border);
            border-radius: 8px;
            color: var(--text-main);
            font-size: 0.95rem;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        input:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.2);
        }
        input[type="date"]::-webkit-calendar-picker-indicator {
            filter: invert(1);
        }

        .fila-doble {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.75rem;
        }

        /* Botones */
        .acciones-form {
            display: flex;
            gap: 0.75rem;
            margin-top: 0.5rem;
        }
        button, .btn {
            padding: 0.7rem 1.1rem;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            transition: all 0.15s ease;
        }
        .btn-guardar {
            flex: 1;
            background-color: var(--accent);
            color: #0f172a;
        }
        .btn-guardar:hover { background-color: var(--accent-hover); color: #fff; }
        .btn-cancelar {
            background-color: transparent;
            border: 1px solid var(--border);
            color: var(--text-muted);
        }
        .btn-cancelar:hover { border-color: var(--text-main); color: var(--text-main); }

        /* Tabla */
        .tabla-contenedor { overflow-x: auto; }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
        }
        th {
            text-align: left;
            padding: 0.85rem 1rem;
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--text-muted);
            border-bottom: 1px solid var(--border);
            white-space: nowrap;
        }
        td {
            padding: 0.95rem 1rem;
            border-bottom: 1px solid rgba(51, 65, 85, 0.5);
            vertical-align: middle;
        }
        tbody tr:hover { background-color: rgba(255, 255, 255, 0.03); }
        tbody tr:last-child td { border-bottom: none; }

        .id-pill {
            background: #0f172a;
            color: var(--text-muted);
            padding: 0.2rem 0.55rem;
            border-radius: 6px;
            font-family: monospace;
            font-size: 0.85rem;
        }
        .dinero {
            font-variant-numeric: tabular-nums;
            font-weight: 600;
            color: var(--success-text);
            white-space: nowrap;
        }
        .acciones-celda {
            display: flex;
            gap: 0.4rem;
        }
        .btn-editar {
            background: rgba(245, 158, 11, 0.15);
            color: var(--warning);
            padding: 0.4rem 0.75rem;
            font-size: 0.8rem;
        }
        .btn-editar:hover { background: var(--warning); color: #0f172a; }
        .btn-eliminar {
            background: rgba(239, 68, 68, 0.15);
            color: var(--danger);
            padding: 0.4rem 0.75rem;
            font-size: 0.8rem;
        }
        .btn-eliminar:hover { background: var(--danger); color: #fff; }
        .vacio {
            text-align: center;
            padding: 2.5rem 1rem;
            color: var(--text-muted);
        }
    </style>
</head>
<body>

    <header>
        <h1>Directorio de Tiendas Mercadona</h1>
        <span class="badge"><?= count($tiendas) ?> <?= count($tiendas) === 1 ? 'tienda activa' : 'tiendas activas' ?></span>
    </header>

    <?php if ($mensaje): ?>
        <div class="alerta-wrap">
            <div class="alerta <?= $tipoMensaje ?>"><?= htmlspecialchars($mensaje) ?></div>
        </div>
    <?php endif; ?>

    <main class="layout">
        <!-- Columna izquierda: Formulario -->
        <section class="card card-sticky">
            <h2><?= $registroEditar ? 'Editar Tienda #' . $registroEditar['id'] : 'Registrar Nueva Tienda' ?></h2>
            <form method="POST" action="<?= htmlspecialchars($_SERVER['PHP_SELF']) ?>">
                <input type="hidden" name="id" value="<?= $registroEditar['id'] ?? '' ?>">

                <label>
                    Dirección *
                    <input type="text" name="direccion" required maxlength="255" value="<?= htmlspecialchars($registroEditar['direccion'] ?? '') ?>">
                </label>

                <label>
                    Localidad *
                    <input type="text" name="localidad" required maxlength="120" value="<?= htmlspecialchars($registroEditar['localidad'] ?? '') ?>">
                </label>

                <label>
                    Dirección + Localidad *
                    <input type="text" name="direccion_localidad" required maxlength="255" value="<?= htmlspecialchars($registroEditar['direccion_localidad'] ?? '') ?>">
                </label>

                <label>
                    Encargado (Único) *
                    <input type="text" name="encargado" required maxlength="150" value="<?= htmlspecialchars($registroEditar['encargado'] ?? '') ?>">
                </label>

                <div class="fila-doble">
                    <label>
                        Teléfono
                        <input type="text" name="telefono" maxlength="20" value="<?= htmlspecialchars($registroEditar['telefono'] ?? '') ?>">
                    </label>

                    <label>
                        Apertura
                        <input type="date" name="fecha_apertura" value="<?= htmlspecialchars($registroEditar['fecha_apertura'] ?? '') ?>">
                    </label>
                </div>

                <label>
                    Ingreso Anual (€)
                    <input type="number" step="0.01" min="0" name="ingreso_anual" value="<?= htmlspecialchars($registroEditar['ingreso_anual'] ?? '0.00') ?>">
                </label>

                <div class="acciones-form">
                    <button type="submit" class="btn-guardar"><?= $registroEditar ? 'Guardar Cambios' : 'Añadir Tienda' ?></button>
                    <?php if ($registroEditar): ?>
                        <a href="<?= htmlspecialchars($_SERVER['PHP_SELF']) ?>" class="btn btn-cancelar">Cancelar</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <!-- Columna derecha: Tabla -->
        <section class="card">
            <h2>Listado de Centros</h2>
            <div class="tabla-contenedor">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Dirección</th>
                            <th>Localidad</th>
                            <th>Dir. Completa</th>
                            <th>Encargado</th>
                            <th>Teléfono</th>
                            <th>Apertura</th>
                            <th>Ingreso Anual</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($tiendas)): ?>
                            <tr><td colspan="9" class="vacio">No hay tiendas registradas en la base de datos.</td></tr>
                        <?php else: ?>
                            <?php foreach ($tiendas as $t): ?>
                                <tr>
                                    <td><span class="id-pill">#<?= $t['id'] ?></span></td>
                                    <td><strong><?= htmlspecialchars($t['direccion']) ?></strong></td>
                                    <td><?= htmlspecialchars($t['localidad']) ?></td>
                                    <td><?= htmlspecialchars($t['direccion_localidad']) ?></td>
                                    <td><?= htmlspecialchars($t['encargado']) ?></td>
                                    <td><?= htmlspecialchars($t['telefono'] ?? '—') ?></td>
                                    <td><?= htmlspecialchars($t['fecha_apertura'] ?? '—') ?></td>
                                    <td class="dinero"><?= number_format((float)$t['ingreso_anual'], 2, ',', '.') ?> €</td>
                                    <td>
                                        <div class="acciones-celda">
                                            <a href="?editar=<?= $t['id'] ?>" class="btn btn-editar">Editar</a>
                                            <a href="?eliminar=<?= $t['id'] ?>" class="btn btn-eliminar" onclick="return confirm('¿Seguro que deseas eliminar esta tienda?');">Borrar</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

</body>
</html>