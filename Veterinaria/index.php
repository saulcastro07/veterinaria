<?php
session_start();


require_once "carrito_funciones.php";
// ======================================
// CONSULTAR PRODUCTOS PARA LA TIENDA
// ======================================

$productosCliente = $conexion->query("
    SELECT id_producto, nombre, descripcion, precio, stock, imagen
    FROM productos
    WHERE activo = 1
    ORDER BY id_producto DESC
");

// Si es administrador, enviarlo a su panel
if (
    isset($_SESSION["admin_id"]) &&
    ($_SESSION["rol"] ?? "") === "administrador"
) {
    header("Location: admin/dashboard.php");
    exit;
}
// Identificar al administrador
$adminLogueado = (
    isset($_SESSION["admin_id"]) &&
    ($_SESSION["rol"] ?? "") === "administrador"
);

// Identificar al empleado
$empleadoLogueado = (
    isset($_SESSION["empleado_id"]) &&
    ($_SESSION["rol"] ?? "") === "empleado"
);

// Identificar al cliente
$clienteLogueado = (
    isset($_SESSION["cliente_id"]) &&
    ($_SESSION["rol"] ?? "") === "cliente"
);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Veterinaria</title>

<link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

<style>
:root {
    --verde: #27865b;
    --verde-oscuro: #176344;
    --verde-claro: #eaf6ef;
    --texto: #263b32;
    --gris: #68766e;
    --blanco: #fff;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

html {
    scroll-behavior: smooth;
    scroll-padding-top: 85px;
}

body {
    font-family: 'Nunito', sans-serif;
    color: var(--texto);
    background: white;
    overflow-x: hidden;
}

a {
    text-decoration: none;
}

/* ENCABEZADO */

header {
    width: 100%;
    height: 85px;
    background: white;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 7%;
    position: sticky;
    top: 0;
    z-index: 1000;
    box-shadow: 0 2px 15px rgba(0,0,0,.06);
}

.logo {
    display: flex;
    align-items: center;
    gap: 10px;
    color: var(--verde);
    font-size: 25px;
    font-weight: 900;
}

.logo-icon {
    width: 43px;
    height: 43px;
    background: var(--verde-claro);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 23px;
    font-weight: 900;
}

.logo small {
    display: block;
    font-size: 10px;
    color: var(--gris);
    letter-spacing: 2px;
}

nav {
    display: flex;
    align-items: center;
    gap: 27px;
}

nav a {
    color: #48574e;
    font-size: 14px;
    font-weight: 700;
    transition: .3s;
}

nav a:hover {
    color: var(--verde);
}

nav a.active {
    color: var(--verde);
}

.header-buttons {
    display: flex;
    gap: 10px;
}
.productos-section {
    padding: 70px 8%;
    background: #f7fbf8;
}

.productos-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
    gap: 25px;
    margin-top: 35px;
}

.producto-card {
    background: white;
    border-radius: 14px;
    overflow: hidden;
    box-shadow: 0 5px 18px rgba(0,0,0,.07);
    transition: transform .3s;
}

.producto-card:hover {
    transform: translateY(-5px);
}

.producto-card img,
.producto-sin-imagen {
    width: 100%;
    height: 210px;
    object-fit: cover;
}

.producto-sin-imagen {
    display: flex;
    justify-content: center;
    align-items: center;
    background: #eaf6ef;
    color: #68766e;
}

.producto-info {
    padding: 20px;
}

.producto-info h3 {
    color: #176344;
    margin-top: 0;
}

.producto-info p {
    color: #68766e;
    line-height: 1.5;
}

.producto-precio {
    color: #27865b;
    font-size: 23px;
    font-weight: bold;
    margin: 15px 0 8px;
}

.producto-stock {
    font-size: 13px;
    color: #68766e;
}

.sin-productos {
    text-align: center;
    width: 100%;
    color: #68766e;
}
.btn {
    padding: 12px 20px;
    border-radius: 8px;
    font-weight: 800;
    font-size: 13px;
    display: inline-block;
    transition: .3s;
    cursor: pointer;
    border: none;
    font-family: inherit;
    text-align: center;
}

.btn-outline {
    color: var(--verde);
    border: 1.5px solid var(--verde);
    background: white;
}

.btn-green {
    background: var(--verde);
    color: white;
}

.btn-green:hover {
    background: var(--verde-oscuro);
    transform: translateY(-2px);
}

.btn-outline:hover {
    background: var(--verde-claro);
}

.menu-toggle {
    display: none;
    background: none;
    border: none;
    font-size: 28px;
    cursor: pointer;
    color: var(--verde);
}

/* PORTADA */

.hero {
    min-height: 570px;
    padding: 70px 8%;
    background: linear-gradient(110deg, #f0f8f1, #e5f3e8);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 50px;
}

.hero-content {
    max-width: 550px;
}

.etiqueta {
    display: inline-block;
    background: white;
    color: var(--verde);
    padding: 9px 17px;
    border-radius: 30px;
    font-size: 13px;
    font-weight: 800;
    margin-bottom: 22px;
}

.hero h1 {
    font-size: clamp(36px, 5vw, 58px);
    line-height: 1.13;
    font-weight: 900;
    margin-bottom: 22px;
}

.hero h1 span {
    color: var(--verde);
}

.hero-content p {
    font-size: 16px;
    line-height: 1.8;
    color: var(--gris);
    margin-bottom: 30px;
}

.hero-buttons {
    display: flex;
    gap: 14px;
    flex-wrap: wrap;
}

.hero-image {
    width: 48%;
    max-width: 550px;
    height: 410px;
    position: relative;
}

.hero-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 30px 30px 30px 90px;
    box-shadow: 0 15px 40px rgba(0,0,0,.13);
}

.floating-card {
    position: absolute;
    bottom: 25px;
    left: -30px;
    background: white;
    border-radius: 12px;
    padding: 17px 22px;
    box-shadow: 0 8px 25px rgba(0,0,0,.1);
}

.floating-card strong {
    display: block;
    font-size: 14px;
}

.floating-card small {
    color: var(--gris);
}

/* BENEFICIOS */

.benefits {
    padding: 30px 8%;
    display: grid;
    grid-template-columns: repeat(3,1fr);
    gap: 25px;
    border-bottom: 1px solid #edf0ed;
}

.benefit {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 14px;
}

.benefit-icon {
    width: 48px;
    height: 48px;
    background: var(--verde-claro);
    color: var(--verde);
    border-radius: 12px;
    display: flex;
    justify-content: center;
    align-items: center;
    font-weight: 900;
    font-size: 20px;
}

.benefit strong {
    display: block;
    font-size: 14px;
}

.benefit small {
    color: var(--gris);
    font-size: 12px;
}

/* SECCIONES */

.section {
    padding: 85px 8%;
    scroll-margin-top: 85px;
}

.section-title {
    text-align: center;
    max-width: 650px;
    margin: 0 auto 45px;
}

.section-title span,
.about-content > span {
    color: var(--verde);
    font-weight: 900;
    font-size: 12px;
    letter-spacing: 2px;
}

.section-title h2 {
    font-size: clamp(28px,4vw,38px);
    margin: 10px 0;
}

.section-title p {
    color: var(--gris);
    font-size: 15px;
    line-height: 1.7;
}

/* SERVICIOS */

.services-grid {
    display: grid;
    grid-template-columns: repeat(3,1fr);
    gap: 25px;
}

.service-card {
    background: white;
    border: 1px solid #e9eee9;
    border-radius: 17px;
    padding: 30px 25px;
    transition: .3s;
}

.service-card:hover {
    transform: translateY(-7px);
    box-shadow: 0 12px 30px rgba(0,0,0,.08);
}

.service-icon {
    width: 60px;
    height: 60px;
    background: var(--verde-claro);
    color: var(--verde);
    border-radius: 15px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 23px;
    font-weight: 900;
    margin-bottom: 20px;
}

.service-card h3 {
    font-size: 19px;
    margin-bottom: 10px;
}

.service-card p {
    font-size: 14px;
    line-height: 1.7;
    color: var(--gris);
}

/* NOSOTROS */

.about {
    background: #f5f9f5;
    display: flex;
    align-items: center;
    gap: 65px;
}

.about-image {
    width: 48%;
    height: 390px;
}

.about-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 25px;
}

.about-content {
    flex: 1;
}

.about-content h2 {
    font-size: clamp(28px,4vw,38px);
    line-height: 1.2;
    margin: 15px 0;
}

.about-content p {
    color: var(--gris);
    line-height: 1.8;
    font-size: 15px;
    margin-bottom: 20px;
}

.about-list {
    list-style: none;
    margin-bottom: 28px;
}

.about-list li {
    margin-bottom: 13px;
    font-size: 14px;
    font-weight: 700;
}

.about-list li::before {
    content: "✓";
    color: var(--verde);
    margin-right: 10px;
    font-weight: 900;
}

/* ARTICULOS */


/* ===== SECCIÓN DE PRODUCTOS PETCARE ===== */

.productos-section {
    background: #f5faf7;
    padding: 75px 5%;
}

.productos-section .section-title {
    text-align: center;
    margin-bottom: 40px;
}

.productos-section .section-title h2 {
    color: #263b32;
    font-size: 38px;
    margin-bottom: 12px;
}

.productos-section .section-title p {
    color: #68766e;
    font-size: 16px;
}

.productos-grid {
    width: 100%;
    max-width: 1250px;
    margin: 0 auto;
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(240px, 280px));
    justify-content: center;
    gap: 25px;
}

.producto-card {
    width: 100%;
    background: white;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 5px 20px rgba(0,0,0,.06);
    border: 1px solid #edf2ee;
    transition: transform .3s, box-shadow .3s;
}

.producto-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 12px 28px rgba(0,0,0,.10);
}

.producto-card img {
    display: block;
    width: 100%;
    height: 210px;
    object-fit: contain;
    padding: 12px;
    background: #ffffff;
}

.producto-sin-imagen {
    width: 100%;
    height: 210px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #eaf6ef;
    color: #68766e;
}

.producto-info {
    padding: 20px;
}

.producto-info h3 {
    color: #176344;
    font-size: 19px;
    margin-bottom: 9px;
}

.producto-info p {
    color: #68766e;
    font-size: 14px;
    line-height: 1.5;
    min-height: 42px;
    margin-bottom: 12px;
}

.producto-precio {
    color: #27865b;
    font-size: 23px;
    font-weight: 800;
    margin-bottom: 9px;
}

.producto-stock {
    color: #68766e;
    font-size: 13px;
}

.sin-productos {
    text-align: center;
    color: #68766e;
    padding: 30px;
}

@media(max-width: 600px) {
    .productos-section {
        padding: 50px 20px;
    }

    .productos-section .section-title h2 {
        font-size: 29px;
    }

    .productos-grid {
        grid-template-columns: minmax(0, 320px);
    }
}


/* FOOTER */

footer {
    background: #1e392b;
    color: white;
    padding: 55px 8% 20px;
}

.footer-grid {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr;
    gap: 45px;
    margin-bottom: 40px;
}

.footer-brand p {
    color: #c3d3c8;
    line-height: 1.8;
    font-size: 14px;
    max-width: 340px;
    margin-top: 15px;
}

.footer-column h3 {
    font-size: 16px;
    margin-bottom: 18px;
}

.footer-column a,
.footer-column p {
    display: block;
    color: #c3d3c8;
    font-size: 13px;
    margin-bottom: 12px;
}

.footer-column a:hover {
    color: white;
}

.footer-bottom {
    border-top: 1px solid #496252;
    padding-top: 20px;
    text-align: center;
    color: #b7c8bc;
    font-size: 12px;
}

/* MENSAJE DE REGISTRO */

.modal {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,.55);
    z-index: 2000;
    align-items: center;
    justify-content: center;
    padding: 20px;
}

.modal.active {
    display: flex;
}

.modal-content {
    background: white;
    max-width: 420px;
    width: 100%;
    padding: 35px;
    border-radius: 17px;
    text-align: center;
    animation: aparecer .25s ease;
}

@keyframes aparecer {
    from {
        opacity: 0;
        transform: translateY(15px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.modal-content h2 {
    color: var(--verde);
    font-size: 24px;
    margin-bottom: 12px;
}

.modal-content p {
    color: var(--gris);
    line-height: 1.7;
    margin-bottom: 25px;
}

.modal-buttons {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.cerrar-modal {
    background: #edf2ee;
    color: var(--texto);
}

/* RESPONSIVE */

@media(max-width: 1050px) {
    header {
        padding: 0 4%;
    }

    nav {
        gap: 15px;
    }

    nav a {
        font-size: 12px;
    }

    .header-buttons .btn {
        padding: 10px;
        font-size: 11px;
    }
}

@media(max-width: 800px) {
    header {
        height: 75px;
        padding: 0 5%;
    }

    .menu-toggle {
        display: block;
    }

    nav {
        display: none;
        position: absolute;
        top: 75px;
        left: 0;
        width: 100%;
        background: white;
        padding: 15px 5%;
        flex-direction: column;
        align-items: stretch;
        gap: 0;
        box-shadow: 0 10px 15px rgba(0,0,0,.08);
    }

    nav.active {
        display: flex;
    }

    nav a {
        padding: 13px 5px;
        border-bottom: 1px solid #edf0ed;
        font-size: 14px;
    }

    .header-buttons {
        display: none;
    }

    .hero {
        flex-direction: column;
        padding: 55px 7%;
        text-align: center;
        gap: 40px;
    }

    .hero-content p {
        max-width: 550px;
        margin-left: auto;
        margin-right: auto;
    }

    .hero-buttons {
        justify-content: center;
    }

    .hero-image {
        width: 100%;
        max-width: 550px;
        height: 350px;
    }

    .benefits {
        padding: 25px 5%;
        gap: 15px;
    }

    .benefit {
        flex-direction: column;
        text-align: center;
    }

    .services-grid,
    .articles-grid {
        grid-template-columns: repeat(2,1fr);
    }

    .about {
        flex-direction: column;
        gap: 35px;
    }

    .about-image {
        width: 100%;
        max-width: 550px;
        height: 330px;
    }

    .contact-grid {
        grid-template-columns: 1fr;
    }

    .footer-grid {
        grid-template-columns: 1fr 1fr;
    }

    .footer-brand {
        grid-column: 1 / -1;
    }
}

@media(max-width: 520px) {
    .logo {
        font-size: 22px;
    }

    .hero {
        padding: 45px 6%;
    }

    .hero h1 {
        font-size: 37px;
    }

    .hero-buttons {
        flex-direction: column;
    }

    .hero-buttons .btn {
        width: 100%;
    }

    .hero-image {
        height: 270px;
    }

    .floating-card {
        left: -5px;
        bottom: 12px;
    }

    .benefits {
        grid-template-columns: 1fr;
        gap: 20px;
    }

    .benefit {
        flex-direction: row;
        justify-content: flex-start;
        text-align: left;
    }

    .section {
        padding: 60px 6%;
    }

    .services-grid,
    .articles-grid {
        grid-template-columns: 1fr;
    }

    .about-image {
        height: 260px;
    }

    .cta {
        margin: 50px 5%;
        padding: 40px 20px;
    }

    .contact-info,
    .contact-form {
        padding: 25px 20px;
    }

    .footer-grid {
        grid-template-columns: 1fr;
        gap: 30px;
    }

    .footer-brand {
        grid-column: auto;
    }
    .usuario-bienvenida {
    color: #27865b;
    font-size: 13px;
    font-weight: 800;
}
}
</style>
</head>

<body>

<!-- ENCABEZADO -->

<header>

    <a href="#inicio" class="logo">
        <div class="logo-icon">P</div>
        <div>
            
            <small>CLÍNICA VETERINARIA</small>
        </div>
    </a>

    <button class="menu-toggle" id="menuToggle"
            aria-label="Abrir menú"
            aria-expanded="false">☰</button>

    <nav id="menu">
        <a href="#inicio" class="active">Inicio</a>
        <a href="#nosotros">Nosotros</a>
        <a href="#servicios">Servicios</a>
        <a href="#articulos">Artículos</a>
        <a href="carrito.php">
    Carrito (<?= array_sum($_SESSION['carrito'] ?? []) ?>)
</a>
        
    </nav>
    

    
<div class="header-buttons">

    <?php if ($adminLogueado): ?>

        <span class="usuario-bienvenida">
            Administrador: <?= htmlspecialchars($_SESSION["admin_nombre"] ?? "") ?>
        </span>

        <a href="admin/dashboard.php" class="btn btn-outline">
            Mi panel
        </a>

        <a href="admin/productos.php" class="btn btn-green">
            Agregar productos
        </a>

        <a href="admin/logout.php" class="btn btn-outline">
            Cerrar sesión
        </a>

    <?php elseif ($empleadoLogueado): ?>

        <span class="usuario-bienvenida">
            Hola, <?= htmlspecialchars($_SESSION["empleado_nombre"] ?? "") ?>
        </span>

        <a href="empleado/dashboard.php" class="btn btn-outline">
            Mi panel
        </a>

        <a href="empleado/logout.php" class="btn btn-green">
            Cerrar sesión
        </a>

    <?php elseif ($clienteLogueado): ?>

    <span class="usuario-bienvenida">
        Hola, <?= htmlspecialchars($_SESSION["cliente_nombre"] ?? "") ?>
    </span>

    <a href="mis_mascotas.php" class="btn btn-outline">
        Mis mascotas
    </a>

    <a href="cita.php" class="btn btn-outline">
        Mis citas
    </a>

    <a href="logout_cliente.php" class="btn btn-green">
        Cerrar sesión
    </a>

    <?php else: ?>

        <a href="registro.php" class="btn btn-outline">
            Registrarse
        </a>

        <a href="acceso.php" class="btn btn-green">
            Iniciar sesión
        </a>

    <?php endif; ?>

</div>


</header>

<!-- INICIO -->

<main>

<section class="hero" id="inicio">

    <div class="hero-content">

        <span class="etiqueta">Cuidado y amor para tus mascotas</span>

        <h1>
            Su bienestar es nuestra
            <span>prioridad.</span>
        </h1>

        <p>
            Nos apasiona cuidar de tus mejores amigos.
            Ofrecemos atención veterinaria profesional, cariño y
            dedicación para que tus mascotas tengan una vida sana y feliz.
        </p>

        

    </div>

   

</section>

<!-- BENEFICIOS -->

<section class="benefits">

    <div class="benefit">
        <div class="benefit-icon">01</div>
        <div>
            <strong>Atención profesional</strong>
            <small>Cuidado especializado</small>
        </div>
    </div>

    <div class="benefit">
        <div class="benefit-icon">02</div>
        <div>
            <strong>Amor por las mascotas</strong>
            <small>Trato amable y responsable</small>
        </div>
    </div>

    <div class="benefit">
        <div class="benefit-icon">03</div>
        <div>
            <strong>Bienestar animal</strong>
            <small>Salud para una vida feliz</small>
        </div>
    </div>

</section>

<!-- NOSOTROS -->

<section class="section about" id="nosotros">

  
    <div class="about-content">

        <span>CONOCE NUESTRA VETERINARIA</span>

        <h2>Más que una veterinaria, somos parte de su familia.</h2>

        <p>
            Creemos que las mascotas merecen una vida
            saludable y feliz. Nuestro compromiso es brindar atención
            de calidad, con responsabilidad, respeto y amor por los animales.
        </p>

        <p>
            Trabajamos para ofrecer un espacio donde los propietarios
            encuentren confianza y sus mascotas reciban el cuidado
            que necesitan en cada etapa de su vida.
        </p>

        <ul class="about-list">
            <li>Atención personalizada.</li>
            <li>Compromiso con el bienestar animal.</li>
            <li>Cuidado responsable y profesional.</li>
            <li>Ambiente amigable para tus mascotas.</li>
        </ul>

        <button class="btn btn-green" onclick="agendarCita()">
            Solicitar una cita
        </button>

    </div>

</section>

<!-- SERVICIOS -->

<section class="section" id="servicios">

    <div class="section-title">
        <span>NUESTROS SERVICIOS</span>
        <h2>Todo lo que tu mascota necesita</h2>
        <p>
            Contamos con diferentes servicios para mantener a tu
            compañero saludable, feliz y lleno de energía.
        </p>
    </div>

    <div class="services-grid">

        <div class="service-card">
            <div class="service-icon">01</div>
            <h3>Consulta veterinaria</h3>
            <p>
                Revisiones generales y valoración del estado de salud
                de tu mascota.
            </p>
        </div>

        <div class="service-card">
            <div class="service-icon">02</div>
            <h3>Vacunación</h3>
            <p>
                Protección y prevención mediante esquemas de
                vacunación adecuados.
            </p>
        </div>

        <div class="service-card">
            <div class="service-icon">03</div>
            <h3>Estética animal</h3>
            <p>
                Baño, corte de pelo y limpieza para mantener
                a tu mascota en buenas condiciones.
            </p>
        </div>

        <div class="service-card">
            <div class="service-icon">04</div>
            <h3>Laboratorio clínico</h3>
            <p>
                Estudios y análisis para apoyar el diagnóstico
                y seguimiento de la salud.
            </p>
        </div>

        <div class="service-card">
            <div class="service-icon">05</div>
            <h3>Salud dental</h3>
            <p>
                Atención y cuidado de la higiene bucal
                de tus mascotas.
            </p>
        </div>

        <div class="service-card">
            <div class="service-icon">06</div>
            <h3>Atención de urgencias</h3>
            <p>
                Valoración veterinaria para situaciones
                que requieren atención inmediata.
            </p>
        </div>

    </div>

</section>

<!-- ARTICULOS -->

<section id="articulos" class="productos-section">

    <div class="section-title">
        <h2>Nuestros productos</h2>
        <p>Encuentra productos para el cuidado de tu mascota.</p>
    </div>

    <div class="productos-grid">

        <?php if ($productosCliente && $productosCliente->num_rows > 0): ?>

            <?php while ($producto = $productosCliente->fetch_assoc()): ?>

                <div class="producto-card">

                    <?php if (!empty($producto["imagen"])): ?>

                        <img
                            src="<?= htmlspecialchars($producto["imagen"]) ?>"
                            alt="<?= htmlspecialchars($producto["nombre"]) ?>"
                        >

                    <?php else: ?>

                        <div class="producto-sin-imagen">
                            Sin imagen disponible
                        </div>

                    <?php endif; ?>

                    <div class="producto-info">

                        <h3>
                            <?= htmlspecialchars($producto["nombre"]) ?>
                        </h3>

                        <p>
                            <?= htmlspecialchars($producto["descripcion"] ?? "") ?>
                        </p>

                        <div class="producto-precio">
                            $<?= number_format($producto["precio"], 2) ?>
                        </div>

                        <span class="producto-stock">
                            Disponible: <?= (int)$producto["stock"] ?>
                        </span>

                        <form
    action="carrito_accion.php"
    method="POST"
    style="margin-top:14px"
>
    <input
        type="hidden"
        name="csrf"
        value="<?= htmlspecialchars(tokenCarrito(), ENT_QUOTES, 'UTF-8') ?>"
    >

    <input
        type="hidden"
        name="id_producto"
        value="<?= (int)$producto['id_producto'] ?>"
    >

    <input
        type="hidden"
        name="accion"
        value="agregar"
    >

    <input
        type="hidden"
        name="cantidad"
        value="1"
    >

    <button type="submit" class="btn btn-green">
        Agregar al carrito
    </button>
</form>

                    </div>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <p class="sin-productos">
                Próximamente tendremos productos disponibles.
            </p>

        <?php endif; ?>

    </div>

</section>

<!-- CONTACTO -->



<!-- AGENDAR CITA -->



</main>

<!-- PIE DE PAGINA -->

<footer>

    <div class="footer-grid">

        <div class="footer-brand">

            <a href="#inicio" class="logo" style="color:white;">
                Veterinaria
            </a>

            <p>
                Cuidamos de tus mascotas con amor, dedicación
                y atención profesional. Porque ellos también
                son parte de nuestra familia.
            </p>

        </div>

        <div class="footer-column">

            <h3>Enlaces rápidos</h3>

            <a href="#inicio">Inicio</a>
            <a href="#nosotros">Nosotros</a>
            <a href="#servicios">Servicios</a>
            <a href="#articulos">Artículos</a>
            

        </div>

        <div class="footer-column">

            <h3>Acceso</h3>

            <a href="registro.php">Registrarse</a>
            <a href="acceso.php">Iniciar sesión</a>
            <a href="#citas">Agendar cita</a>

        </div>

    </div>

    

</footer>

<!-- VENTANA DE REGISTRO -->

<div class="modal" id="modalRegistro">

    <div class="modal-content">

        <h2>Necesitas registrarte</h2>

        <p>
            Para poder agendar una cita veterinaria primero
            necesitas crear una cuenta en nuestra plataforma.
            Regístrate para continuar con tu solicitud.
        </p>

        <div class="modal-buttons">

            <a href="registro.php" class="btn btn-green">
                Registrarme ahora
            </a>

            <a href="acceso.php" class="btn btn-outline">
                Ya tengo una cuenta
            </a>

            <button class="btn cerrar-modal" onclick="cerrarModal()">
                Cancelar
            </button>

        </div>

    </div>

</div>

<!-- JAVASCRIPT -->

<script>

const menuToggle = document.getElementById('menuToggle');
const menu = document.getElementById('menu');

menuToggle.addEventListener('click', function() {

    const abierto = menu.classList.toggle('active');

    menuToggle.textContent = abierto ? '×' : '☰';

    menuToggle.setAttribute('aria-expanded', abierto);

});

menu.querySelectorAll('a').forEach(function(link) {

    link.addEventListener('click', function() {

        menu.classList.remove('active');
        menuToggle.textContent = '☰';
        menuToggle.setAttribute('aria-expanded', 'false');

    });

});

// Navegación: marcar apartado activo

const secciones = document.querySelectorAll(
    '#inicio, #nosotros, #servicios, #articulos, #contacto'
);

const enlacesMenu = document.querySelectorAll('#menu a');

const observador = new IntersectionObserver(function(entries) {

    entries.forEach(function(entry) {

        if (entry.isIntersecting) {

            enlacesMenu.forEach(function(link) {
                link.classList.toggle(
                    'active',
                    link.getAttribute('href') === '#' + entry.target.id
                );
            });

        }

    });

}, {
    rootMargin: '-25% 0px -65% 0px'
});

secciones.forEach(function(seccion) {
    observador.observe(seccion);
});

// Agendar cita: solicitar registro

function agendarCita() {

    <?php if ($clienteLogueado): ?>

        window.location.href = "cita.php";

    <?php else: ?>

        document.getElementById('modalRegistro').classList.add('active');

    <?php endif; ?>

}

function cerrarModal() {
    document.getElementById('modalRegistro').classList.remove('active');
}

// Cerrar modal al hacer clic fuera

document.getElementById('modalRegistro').addEventListener('click', function(e) {

    if (e.target === this) {
        cerrarModal();
    }

});

// Formulario de contacto

function enviarMensaje(event) {
    event.preventDefault();

    alert('El formulario todavía necesita conectarse al sistema para enviar mensajes.');

}

window.addEventListener('resize', function() {

    if (window.innerWidth > 800) {
        menu.classList.remove('active');
        menuToggle.textContent = '☰';
        menuToggle.setAttribute('aria-expanded', 'false');
    }

});

</script>

</body>
</html>
