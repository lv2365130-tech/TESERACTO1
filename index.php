<?php
// Aplicación Monolítica - Hipercubo 4D
$tituloAplicacion = "Hipercubo (Teseracto) en Three.js";
$colorFondo = "#050510"; // Azul muy oscuro
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <!-- El viewport con user-scalable=no es crucial para que el táctil funcione sin hacer zoom a la página -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?php echo $tituloAplicacion; ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            background-color: <?php echo $colorFondo; ?>;
            overflow: hidden; /* Evita barras de desplazamiento */
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            touch-action: none; /* Previene comportamientos táctiles por defecto del navegador */
        }
        canvas {
            display: block;
            width: 100vw;
            height: 100vh;
        }
        #ui-container {
            position: absolute;
            top: 20px;
            width: 100%;
            text-align: center;
            color: #00ffff;
            pointer-events: none; /* Permite que los clics pasen a través de la UI hacia el canvas */
            text-shadow: 0 0 10px rgba(0, 255, 255, 0.5);
        }
        h1 { font-size: 1.5rem; margin-bottom: 5px; }
        p { font-size: 0.9rem; opacity: 0.8; }
    </style>
</head>
<body>

    <div id="ui-container">
        <h1><?php echo $tituloAplicacion; ?></h1>
        <p>Arrastra con el mouse o pantalla táctil para mover el eje 3D</p>
    </div>

    <!-- Librerías de Three.js desde CDN -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/three@0.128.0/examples/js/controls/OrbitControls.js"></script>

    <script>
        // 1. CONFIGURACIÓN BÁSICA DE THREE.JS
        const scene = new THREE.Scene();
        const camera = new THREE.PerspectiveCamera(60, window.innerWidth / window.innerHeight, 0.1, 1000);
        camera.position.z = 6;

        const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
        renderer.setSize(window.innerWidth, window.innerHeight);
        renderer.setPixelRatio(window.devicePixelRatio); // Mejora la nitidez en móviles
        document.body.appendChild(renderer.domElement);

        // 2. CONTROLES (Mouse y Táctil)
        const controls = new THREE.OrbitControls(camera, renderer.domElement);
        controls.enableDamping = true; // Movimiento con inercia suave
        controls.dampingFactor = 0.05;
        controls.enablePan = false;

        // 3. MATEMÁTICAS DEL HIPERCUBO (4D)
        const vertices4D = [];
        // Un teseracto tiene 16 vértices (2^4)
        for (let i = 0; i < 16; i++) {
            vertices4D.push({
                x: (i & 1) ? 1 : -1,
                y: (i & 2) ? 1 : -1,
                z: (i & 4) ? 1 : -1,
                w: (i & 8) ? 1 : -1
            });
        }

        const edges = [];
        // Conectamos los vértices que difieren en exactamente una coordenada (32 aristas)
        for (let i = 0; i < 16; i++) {
            for (let j = i + 1; j < 16; j++) {
                let diffCount = 0;
                if (vertices4D[i].x !== vertices4D[j].x) diffCount++;
                if (vertices4D[i].y !== vertices4D[j].y) diffCount++;
                if (vertices4D[i].z !== vertices4D[j].z) diffCount++;
                if (vertices4D[i].w !== vertices4D[j].w) diffCount++;
                if (diffCount === 1) edges.push([i, j]);
            }
        }

        // 4. CREACIÓN DE LA GEOMETRÍA EN 3D
        const materialLinea = new THREE.LineBasicMaterial({ 
            color: 0x00ffff, 
            transparent: true, 
            opacity: 0.8 
        });
        
        const geometry = new THREE.BufferGeometry();
        // 32 aristas * 2 puntos por arista * 3 coordenadas (x,y,z)
        const posiciones = new Float32Array(edges.length * 2 * 3);
        geometry.setAttribute('position', new THREE.BufferAttribute(posiciones, 3));
        
        const lineas = new THREE.LineSegments(geometry, materialLinea);
        scene.add(lineas);

        // Opcional: Agregar puntos en los vértices para mejor visualización
        const materialPuntos = new THREE.PointsMaterial({ color: 0xffffff, size: 0.15 });
        const geometriaPuntos = new THREE.BufferGeometry();
        const posicionesPuntos = new Float32Array(16 * 3);
        geometriaPuntos.setAttribute('position', new THREE.BufferAttribute(posicionesPuntos, 3));
        const puntos = new THREE.Points(geometriaPuntos, materialPuntos);
        scene.add(puntos);

        // 5. LÓGICA DE ROTACIÓN Y PROYECCIÓN
        let angle = 0;

        function rotar4D(v, angle) {
            // Rotación en el plano XW (genera el efecto de entrar/salir de sí mismo)
            let x = v.x * Math.cos(angle) - v.w * Math.sin(angle);
            let w = v.x * Math.sin(angle) + v.w * Math.cos(angle);
            
            // Rotación extra en el plano ZW para mayor complejidad
            let z = v.z * Math.cos(angle * 0.5) - w * Math.sin(angle * 0.5);
            w = v.z * Math.sin(angle * 0.5) + w * Math.cos(angle * 0.5);

            return { x: x, y: v.y, z: z, w: w };
        }

        function proyectar3D(v) {
            // Proyección estereográfica de 4D a 3D
            const distance = 2.5; 
            const factor = 1 / (distance - v.w);
            return {
                x: v.x * factor * 2,
                y: v.y * factor * 2,
                z: v.z * factor * 2
            };
        }

        // 6. BUCLE DE ANIMACIÓN
        function animate() {
            requestAnimationFrame(animate);

            angle += 0.01; // Velocidad de rotación 4D

            const attrPosiciones = geometry.attributes.position;
            const attrPuntos = geometriaPuntos.attributes.position;
            
            // Proyectar todos los vértices actuales
            const verticesProyectados = vertices4D.map(v => proyectar3D(rotar4D(v, angle)));

            // Actualizar posiciones de las aristas
            let idxAristas = 0;
            for (let i = 0; i < edges.length; i++) {
                let p1 = verticesProyectados[edges[i][0]];
                let p2 = verticesProyectados[edges[i][1]];

                attrPosiciones.setXYZ(idxAristas++, p1.x, p1.y, p1.z);
                attrPosiciones.setXYZ(idxAristas++, p2.x, p2.y, p2.z);
            }

            // Actualizar posiciones de los puntos
            for (let i = 0; i < 16; i++) {
                let p = verticesProyectados[i];
                attrPuntos.setXYZ(i, p.x, p.y, p.z);
            }

            attrPosiciones.needsUpdate = true;
            attrPuntos.needsUpdate = true;

            controls.update(); // Necesario para el damping de los controles
            renderer.render(scene, camera);
        }

        animate();

        // 7. RESPONSIVIDAD (Adaptación a cualquier resolución)
        window.addEventListener('resize', () => {
            camera.aspect = window.innerWidth / window.innerHeight;
            camera.updateProjectionMatrix();
            renderer.setSize(window.innerWidth, window.innerHeight);
        });
    </script>
</body>
</html>