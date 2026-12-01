<?php
/*
- @author: Álvaro Calderón Pérez
- @since: 01/12/2026
- Página cambiarPassword.php.
*/
require_once '../config/configDBPDO.php';
require_once '../core/231018libreriaValidacion.php';

session_start();

// Control de acceso: si no hay sesión iniciada, redirige al login
if (!isset($_SESSION['usuarioACPDWESProyectoLoginLogoffTema5'])) {
    header("Location: ./login.php");
    exit;
}

// Si pulsa cancelar, vuelve a editar perfil
if (isset($_REQUEST['cancelar'])) {
    header("Location: ./editarPerfil.php");
    exit;
}

$entradaOK = true;
$aError = [
    'contrasena' => "",
    'nuevacontrasena' => ""
];

if (isset($_REQUEST["cambiar"])) {
    $contrasenaActual = trim($_REQUEST["contrasena"]);
    $nuevaContrasena = trim($_REQUEST["nuevacontrasena"]);
    $segundaContrasena = trim($_REQUEST["segundaContrasena"]);

    $aError["contrasena"] = validacionFormularios::comprobarAlfaNumerico($contrasenaActual, 100, 1, 1);
    $aError["nuevacontrasena"] = validacionFormularios::validarPassword($nuevaContrasena, 32, 4, 2, 1);

    // Solo hacemos las comprobaciones extra si la nueva contraseña pasó la validación inicial
    if (empty($aError["nuevacontrasena"])) {
        if ($nuevaContrasena !== $segundaContrasena) {
            $aError["nuevacontrasena"] = "Error, las contraseñas no son iguales";
        } elseif ($nuevaContrasena === $contrasenaActual) {
            $aError["nuevacontrasena"] = "Error, la nueva contraseña no puede ser igual a la anterior";
        }
    }

    foreach ($aError as $value) {
        if (!empty($value)) {
            $entradaOK = false;
        }
    }

    // Comprobar la contraseña actual en la base de datos
    if ($entradaOK) {
        try {
            $miDB = new PDO(DSN, USERNAME, PASSWORD);

            $sqlSelectContrasena = <<<sql
                SELECT * FROM T01_Usuario
                WHERE T01_CodUsuario = :codUsuario
                AND T01_Password = SHA2(:contrasena, 256)
                sql;

            $selectUsuarioContrasena = $miDB->prepare($sqlSelectContrasena);
            $selectUsuarioContrasena->execute([
                ':codUsuario' => $_SESSION['usuarioACPDWESProyectoLoginLogoffTema5']['T01_CodUsuario'],
                ':contrasena' => $_SESSION['usuarioACPDWESProyectoLoginLogoffTema5']['T01_CodUsuario'] . $contrasenaActual
            ]);

            if ($selectUsuarioContrasena->rowCount() != 1) {
                $aError["contrasena"] = "Error, la contraseña actual es incorrecta";
                $entradaOK = false;
            }
        } catch (PDOException $miExceptionPDO) {
            $entradaOK = false;
            echo "<h3 style='margin-top:0;'>Error en la base de datos.</h3>";
            echo "<p><b>Mensaje:</b> " . $miExceptionPDO->getMessage() . "</p>";
            echo "<p><b>Código:</b> " . $miExceptionPDO->getCode() . "</p>";
        }
    }
} else {
    $entradaOK = false;
}

// Si todo es correcto, actualizamos la contraseña y la sesión
if ($entradaOK) {
    try {
        $sqlUpdate = <<<sql
            UPDATE T01_Usuario 
            SET T01_Password = SHA2(:contrasenaNuevo, 256)
            WHERE T01_CodUsuario = :usuario
            sql;

        $actualizarContrasena = $miDB->prepare($sqlUpdate);
        $actualizarContrasena->execute([
            ':contrasenaNuevo' => $_SESSION['usuarioACPDWESProyectoLoginLogoffTema5']['T01_CodUsuario'] . $nuevaContrasena,
            ':usuario' => $_SESSION['usuarioACPDWESProyectoLoginLogoffTema5']['T01_CodUsuario']
        ]);

        // Recogemos los datos actualizados y los guardamos como array en la sesión
        $sqlSelect = "SELECT * FROM T01_Usuario WHERE T01_CodUsuario = :codUsuario";
        $selectUsuario = $miDB->prepare($sqlSelect);
        $selectUsuario->execute([
            ':codUsuario' => $_SESSION['usuarioACPDWESProyectoLoginLogoffTema5']['T01_CodUsuario']
        ]);

        $_SESSION['usuarioACPDWESProyectoLoginLogoffTema5'] = $selectUsuario->fetch(PDO::FETCH_ASSOC);

        unset($miDB);
        header("Location: ./editarPerfil.php");
        exit;
    } catch (PDOException $miExceptionPDO) {
        echo "<h3 style='margin-top:0;'>Error al actualizar la contraseña.</h3>";
        echo "<p><b>Mensaje:</b> " . $miExceptionPDO->getMessage() . "</p>";
        echo "<p><b>Código:</b> " . $miExceptionPDO->getCode() . "</p>";
    }
}

if (isset($miDB)) {
    unset($miDB);
}
?>
<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Tema 5 · Login Logoff · Álvaro Calderón Pérez</title>
        <link rel="stylesheet" href="../webroot/css/estilosCam.css">
    </head>
    <body>
        <nav>
            <img src="../webroot/images/logo.png" alt="logo">
            <h2>Cambio de Contraseña</h2>
        </nav>

        <main>
            <div class="container">
                <br>
                <h3>Introduce la Nueva Contraseña</h3>
                <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="post" novalidate>
                    <table class="formularioUsuario">
                        <tr>
                            <td><label for="contrasena">Contraseña Actual:</label></td>
                            <td><input type="password" name="contrasena" id="contrasena" value="<?php echo !empty($_REQUEST["contrasena"]) && empty($aError["contrasena"]) ? htmlspecialchars($_REQUEST["contrasena"]) : ''; ?>"/></td>
                            <?php echo !empty($aError["contrasena"]) ? "<td><span style='color:red;'>" . $aError['contrasena'] . "</span></td>" : '<td></td>'; ?>
                        </tr>
                        <tr>
                            <td><label for="nuevacontrasena">Nueva Contraseña:</label></td>
                            <td><input type="password" name="nuevacontrasena" id="nuevacontrasena" value="<?php echo !empty($_REQUEST["nuevacontrasena"]) && empty($aError["nuevacontrasena"]) ? htmlspecialchars($_REQUEST["nuevacontrasena"]) : ''; ?>"/></td>
                            <?php echo !empty($aError["nuevacontrasena"]) ? "<td><span style='color:red;'>" . $aError['nuevacontrasena'] . "</span></td>" : '<td></td>'; ?>
                        </tr>
                        <tr>
                            <td><label for="segundaContrasena">Reescribir Nueva Contraseña:</label></td>
                            <td><input type="password" name="segundaContrasena" id="segundaContrasena" value="<?php echo !empty($_REQUEST["segundaContrasena"]) && empty($aError["nuevacontrasena"]) ? htmlspecialchars($_REQUEST["segundaContrasena"]) : ''; ?>"/></td>
                            <td></td>
                        </tr>
                    </table>
                    <br/>
                    <input type="submit" name="cambiar" id="cambiar" class="cambiar" value="Cambiar Contraseña"/>
                    <input type="submit" name="cancelar" id="cancelar" value="Cancelar"/>
                    <br/>
                </form>
            </div>
        </main>

        <footer>
            <div>
                <a href="../../ACPDWESProyectoDWES/indexProyectoDWES.php" color="white">Álvaro Calderón Pérez</a>
                <a href="../indexProyectoLoginLogoffTema5.php"><img src="../webroot/images/casa_blanca.png" alt="home"></a>
            </div>
        </footer>
    </body>
</html>

