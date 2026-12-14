USE textilia_ai;

INSERT INTO usuarios (nombre, usuario, password_hash, rol, proceso_id, activo) VALUES
('Ana Operaria', 'operario', '$2y$10$AjVqUt1mGfWcXcj0197hZedG8C2zRXyOUlNyp4OsGmcMcU72zo1Gi', 'operario', 6, 1),
('Carlos Supervisor', 'supervisor', '$2y$10$0d2fI6nq1Jyyc.SzkFPTPuL8IWHKiD/vOGxzl/wfGrZ77coMgEY0q', 'supervisor', 6, 1),
('Lucia Planeamiento', 'planeamiento', '$2y$10$CAMW3uEFzaRhIqziMTvwmeyX8o5k4ZLZmTDlE.PZZDTJAwJfmaQuO', 'planeamiento', NULL, 1);

INSERT INTO categorias (nombre, descripcion) VALUES
('Procedimientos operativos', 'Instrucciones y pasos de trabajo en planta'),
('Calidad', 'Controles y criterios de calidad'),
('Seguridad', 'Medidas de seguridad y reporte de riesgos'),
('Mantenimiento', 'Reporte y atención básica de equipos');

INSERT INTO fuentes (nombre_documento, referencia, fecha, version) VALUES
('Manual de Operaciones de Corte', 'MOP-CORTE-01', '2026-11-10', 'v1.2'),
('Procedimiento de Control de Calidad', 'PROC-CAL-02', '2026-10-05', 'v1.0'),
('Protocolo de Seguridad en Planta', 'SEG-PLANTA-03', '2026-09-20', 'v2.0'),
('Instructivo de Reporte de Fallas', 'MANT-REP-01', '2026-11-01', 'v1.1'),
('Plan de Producción Textil', 'PLAN-PROD-05', '2026-12-01', 'v1.0'),
('Matriz de incidencias de planta', 'INC-PLANTA-01', '2026-12-14', 'v1.0'),
('Guía de Seguridad y Salud Ocupacional', 'SST-TDV-01', '2026-12-14', 'v1.0'),
('Procedimiento de Quejas y Denuncias', 'PROC-QD-01', '2026-12-14', 'v1.0'),
('Mapa de Procesos Textil del Valle', 'PROC-TDV-00', '2026-12-14', 'v1.0'),
('Manual de Operaciones de Tejeduría', 'MOP-TEJ-01', '2026-12-14', 'v1.0'),
('Manual de Tintorería e Hilos', 'MOP-TIN-01', '2026-12-14', 'v1.0'),
('Instructivo de Estampado y Bordado', 'INS-EST-01', '2026-12-14', 'v1.0'),
('Procedimiento de Lavandería Industrial', 'PROC-LAV-01', '2026-12-14', 'v1.0'),
('Manual de Acabados y Empaque', 'MOP-ACA-01', '2026-12-14', 'v1.0');

INSERT INTO responsables (area, rol, contacto, activo) VALUES
('Mantenimiento', 'Jefe de Mantenimiento', 'mant@textilia.local', 1),
('Calidad', 'Coordinador de Calidad', 'calidad@textilia.local', 1),
('Producción', 'Supervisor de Línea', 'linea@textilia.local', 1),
('Planeamiento', 'Analista de Planeamiento', 'planeamiento@textilia.local', 1),
('Seguridad', 'Responsable de Seguridad', 'seguridad@textilia.local', 1),
('SST', 'Responsable de SST', 'sst@textilia.local', 1),
('Abastecimiento', 'Responsable de Abastecimiento', 'abastecimiento@textilia.local', 1),
('Tejeduría', 'Jefe de Tejeduría', 'tejeduria@textilia.local', 1),
('Tintorería', 'Jefe de Tintorería', 'tintoreria@textilia.local', 1),
('Estampado y Bordado', 'Coordinador de Estampado y Bordado', 'estampado@textilia.local', 1),
('Lavandería', 'Supervisor de Lavandería', 'lavanderia@textilia.local', 1),
('Acabados', 'Supervisor de Acabados', 'acabados@textilia.local', 1);

INSERT INTO base_conocimientos (categoria_id, pregunta, respuesta, palabras_clave, sinonimos, fuente_id, version, fecha_actualizacion, estado) VALUES
(1, '¿Cómo reporto una falla de máquina?', 'Detenga la máquina de forma segura, coloque la señal de equipo fuera de servicio, avise a su supervisor de línea y registre la falla en el formato de mantenimiento indicando código de máquina, hora y descripción del problema. No intente reparaciones no autorizadas.', 'falla,maquina,reporte,averia,mantenimiento,detener', 'malograda,dañada,no prende,no funciona,descompuesta', 4, 'v1.1', '2026-11-01 09:00:00', 1),
(1, '¿Cuál es el procedimiento para iniciar una orden de corte?', 'Verifique la orden de producción, confirme tela y cantidad, revise el molde aprobado, inspeccione la mesa de corte y registre el inicio en la hoja de control antes de cortar.', 'corte,orden,iniciar,procedimiento,tela,molde', 'empezar corte,comenzar orden,arrancar corte', 1, 'v1.2', '2026-11-10 08:30:00', 1),
(2, '¿Qué hago si encuentro una prenda con defecto?', 'Separe la prenda defectuosa, identifíquela con etiqueta de no conforme, registre el defecto en el formato de calidad y comunique al coordinador de calidad para su evaluación.', 'defecto,prenda,calidad,no conforme,rechazo', 'mala,fallada,manchada,rota,error', 2, 'v1.0', '2026-10-05 10:00:00', 1),
(3, '¿Qué debo hacer ante un accidente en planta?', 'Detenga la actividad cercana si es seguro, active el aviso al responsable de seguridad y al supervisor, brinde apoyo según protocolo y no mueva al afectado salvo riesgo mayor. Registre el incidente en el formato correspondiente.', 'accidente,seguridad,planta,emergencia,lesion', 'caida,golpe,herido,incidente', 3, 'v2.0', '2026-09-20 11:00:00', 1),
(1, '¿Cómo solicito material para producción?', 'Revise el requerimiento de la orden, confirme stock disponible con almacén y solicite el material con el vale firmado por el supervisor de línea. Registre código de orden y cantidad entregada.', 'material,solicitar,produccion,almacen,vale', 'pedir tela,pedir insumos,abastecimiento', 5, 'v1.0', '2026-12-01 08:00:00', 1),
(4, '¿A quién aviso si una máquina se detiene inesperadamente?', 'Avise primero al supervisor de línea para asegurar el área y luego al jefe de mantenimiento. Registre hora de parada, máquina y síntoma observado.', 'maquina,detiene,parada,aviso,mantenimiento,supervisor', 'se paro,se apago,paro inesperado', 4, 'v1.1', '2026-11-01 09:30:00', 1),
(2, '¿Cómo se realiza el control de calidad al finalizar el lote?', 'Al finalizar el lote, tome la muestra definida, verifique medidas, costuras y acabado según ficha técnica, registre resultados y marque el lote como aprobado u observado.', 'control,calidad,lote,finalizar,inspeccion', 'revision final,verificar lote,terminar lote', 2, 'v1.0', '2026-10-05 10:30:00', 1),
(4, '¿Qué hago si se rompen los hilos o las agujas?', 'Detenga la máquina de forma segura, revise tensión, aguja y remalle solo dentro de su alcance autorizado. Si persiste la rotura, puntadas saltadas o desajuste de tensión, avise a Mantenimiento indicando máquina, hora y repuesto requerido.', 'hilos,agujas,rotura,puntadas,tension,remalle,calibracion', 'se rompe el hilo,aguja rota,puntadas saltadas,tension alta', 6, 'v1.0', '2026-12-14 10:00:00', 1),
(2, '¿Qué hago si el lote de tela cambia de tono o se encoge?', 'Separe el lote observado, conserve la etiqueta de identificación y comunique de inmediato a Calidad. No mezcle lotes con diferencia de tono ni continúe con rollos con fallas de origen o hilos de baja resistencia hasta la evaluación.', 'tono,lote,tintoreria,encogimiento,rollos,hilos,resistencia', 'tela mas oscura,tejido encogido,rollo defectuoso,hilos debiles', 6, 'v1.0', '2026-12-14 10:05:00', 1),
(1, '¿Cómo actúo ante piezas cortadas con medidas desfasadas o retrabajo?', 'Marque las piezas como no conformes, no las mezcle con la producción correcta y avise al Supervisor de Línea. Registre la cantidad en compostura o retrabajo y el tiempo de espera para identificar el cuello de botella.', 'medidas,desfasadas,reproceso,retrabajo,compostura,cuello de botella', 'piezas mal cortadas,rework,esperando piezas,desbalanceo', 6, 'v1.0', '2026-12-14 10:10:00', 1),
(3, '¿Qué reporto si tengo dolor lumbar o tendinitis?', 'Interrumpa la postura forzada, informe al Supervisor de Línea y registre el malestar en SST. No ignore fatiga muscular, dolores cervicales o lumbares repetitivos; solicite evaluación ergonómica y rotación de puesto.', 'tendinitis,dolor lumbar,cervical,fatiga,postura,ergonomia', 'me duele la espalda,dolor de cuello,fatiga muscular,lesion', 7, 'v1.0', '2026-12-14 10:15:00', 1),
(3, '¿Qué hago si me pincho con una aguja o me corto?', 'Lave la zona, aplique la atención básica autorizada y avise de inmediato a SST y al supervisor. Registre el pinchazo, corte superficial o atrapamiento, y verifique que las guardas de seguridad estén correctamente colocadas.', 'pinchazo,aguja,corte,guardas,atrapamiento,accidente', 'me pinche,herida,corte superficial,sin guarda', 7, 'v1.0', '2026-12-14 10:20:00', 1),
(3, '¿Cómo reporto pelusa, ruido, calor o poca luz?', 'Comunique la condición a SST indicando la estación de trabajo. Use los EPP correspondientes, reporte exposición continua a pelusa o microfibras, ruido de maquinaria, calor o vapor en tintorería y planchado, e iluminación insuficiente en inspección.', 'pelusa,microfibras,ruido,calor,vapor,iluminacion,inspeccion', 'mucho polvo,calor,planchado,poca luz,zona ruidosa', 7, 'v1.0', '2026-12-14 10:25:00', 1),
(1, '¿Cómo registro una parada que no depende de mí?', 'Anote hora, máquina y motivo de la parada, avise al Supervisor de Línea y registre el evento para Planeamiento. Las paradas no imputables al operario y los cambios frecuentes de estilo o modelo deben quedar documentados para ajustar la meta diaria.', 'cuota,meta,parada,estilo,modelo,planeamiento,eficiencia', 'no alcanzo la meta,cambio de modelo,parada de maquina,curva de aprendizaje', 8, 'v1.0', '2026-12-14 10:30:00', 1),
(1, '¿A quién aviso si faltan etiquetas o botones?', 'Aviso al Responsable de Abastecimiento con el código de orden y la lista de avíos faltantes. Si además hay desorden en pasillos o estaciones, registre la zona para corregirlo antes de continuar.', 'avios,etiquetas,botones,hilos,desorden,pasillos,abastecimiento', 'no hay botones,sin etiquetas,pasillo desordenado,faltan hilos', 8, 'v1.0', '2026-12-14 10:35:00', 1),
(3, '¿Dónde presento una queja o denuncia?', 'Use el Procedimiento de Quejas y Denuncias de Textil del Valle. Puede canalizar reclamos operativos, laborales o de seguridad ante SST; las supervisiones de seguridad industrial también pueden ser fiscalizadas por Sunafil.', 'queja,denuncia,reclamo,sunafil,seguridad industrial,reporte', 'reclamo laboral,procedimiento quejas,seguridad industrial', 7, 'v1.0', '2026-12-14 10:40:00', 1),
(1, '¿Cuáles son los procesos productivos de Textil del Valle?', 'La cadena principal consta de 6 etapas: 1. Materia Prima, 2. Tejeduría, 3. Tintorería, 4. Corte, 5. Costura y 6. Acabados. Además incluye subprocesos especializados según requerimiento del pedido: Tintorería de hilos (entre Materia Prima y Tejeduría), Estampado en tela (entre Tintorería y Corte), Bordado & Transfer y Estampado en prenda (entre Corte y Costura), y Lavandería (entre Costura y Acabados).', 'procesos,flujo,etapas,textil del valle,cadena,produccion', 'mapa de procesos,areas productivas,secuencia textil,ruta de produccion', 9, 'v1.0', '2026-12-14 11:00:00', 1),
(1, '¿Cómo funciona la etapa de Materia Prima y Tintorería de hilos?', 'En Materia Prima se recibe, clasifica y verifica el algodón o hilado según ficha técnica. Cuando el diseño requiere hilo pre-teñido (como en tejidos listados o jacquard), el lote pasa por el subproceso de Tintorería de hilos antes de ingresar a Tejeduría.', 'materia prima,hilado,algodon,tintoreria de hilos,hilo tenido', 'recepcion de hilo,teñido de hilos,fibra,materia prima', 11, 'v1.0', '2026-12-14 11:05:00', 1),
(1, '¿Qué modalidades de tejido existen en Tejeduría?', 'En el área de Tejeduría se trabaja con 5 modalidades de máquina según el tejido solicitado en la orden: Circular, Listados, Minijacquard, Rectilíneo y Rec. Jacquard. Verifique la programación de galga, tensión y título de hilo antes de iniciar el rollo.', 'tejeduria,circular,listados,minijacquard,rectilineo,jacquard,tejido', 'tejer,telares,maquina circular,rec jacquard,cuellos rectilineos', 10, 'v1.0', '2026-12-14 11:10:00', 1),
(1, '¿Qué diferencia hay entre Tintorería y Estampado en tela?', 'En Tintorería se realiza el teñido de la tela proveniente de Tejeduría, controlando curva de color y solidez. Antes de pasar a Corte, la tela puede derivarse al subproceso de Estampado en tela en modalidad Digital (Reactivo o Sublimación) según la ficha de diseño.', 'tintoreria,estampado en tela,digital,reactivo,sublimacion,tenido', 'teñir tela,estampado digital,sublimado,reactivo', 11, 'v1.0', '2026-12-14 11:15:00', 1),
(1, '¿Qué procesos se realizan entre Corte y Costura?', 'Después de Corte, las piezas pueden pasar directamente a Costura o derivarse primero a Bordado & Transfer o a Estampado en prenda (modalidad Serigráfico). Verifique que las piezas estén completas y etiquetadas por talla y lote antes de enviarlas a costura.', 'bordado,transfer,estampado en prenda,serigrafico,corte,costura', 'serigrafia,bordar,aplicacion transfer,estampado de piezas', 12, 'v1.0', '2026-12-14 11:20:00', 1),
(1, '¿Cómo se ejecuta la etapa de Costura?', 'En Costura se ensamblan las piezas cortadas (o previamente bordadas/estampadas) siguiendo la hoja de operaciones de la línea. Al concluir el armado, las prendas avanzan directamente a Acabados o pasan antes por el subproceso de Lavandería.', 'costura,confeccion,ensamblaje,linea,operaciones,prenda', 'coser,armado de prenda,linea de costura', 1, 'v1.0', '2026-12-14 11:25:00', 1),
(1, '¿Qué tratamientos se aplican en Lavandería?', 'Lavandería es un subproceso entre Costura y Acabados donde se aplican acabados húmedos o especiales a la prenda confeccionada: Tinte para ropa, Core y Nitrógeno. Confirme receta, carga y tiempo de ciclo antes de descargar el lote hacia Acabados.', 'lavanderia,tinte para ropa,core,nitrogeno,lavado', 'teñido en prenda,lavado nitrogeno,proceso core,lavanderia industrial', 13, 'v1.0', '2026-12-14 11:30:00', 1),
(1, '¿Qué actividades incluye la etapa de Acabados?', 'Acabados es la etapa final (6) tras Costura o Lavandería: comprende vaporizado, planchado, revisión final de calidad, colocación de etiquetas/avíos, doblado y empaque para despacho.', 'acabados,planchado,vaporizado,etiquetado,empaque,final', 'etapa final,terminado,empacado,acabado de prenda', 14, 'v1.0', '2026-12-14 11:35:00', 1),
(4, '¿Qué hago si la cuchilla de corte pierde filo o se traba?', 'Detenga la cortadora, desconecte la alimentación eléctrica y coloque el aviso de mantenimiento. No intente afilar o destrabar manualmente sin guarda; reporte de inmediato al Supervisor de Línea y a Mantenimiento.', 'cuchilla,corte,filo,traba,cortadora,mantenimiento', 'cuchilla sin filo,maquina de corte trabada,no corta tela', 1, 'v1.0', '2026-12-14 12:00:00', 1),
(2, '¿Cómo verifico el molde y la talla antes de cortar un lote?', 'Compare el código de molde con la ficha técnica de la orden, confirme la curva de tallas en el tizado y verifique el sentido del hilo de la tela antes de iniciar el corte.', 'molde,talla,tizado,corte,lote,ficha tecnica', 'verificar molde,revisar talla,patron de corte', 1, 'v1.0', '2026-12-14 12:05:00', 1),
(3, '¿Qué EPP debo usar según mi área de trabajo?', 'En Corte use guante anticorte de malla y lentes; en Costura y Tejeduría protección auditiva y mascarilla para pelusa; en Tintorería y Lavandería guantes químicos, botas antideslizantes y careta.', 'epp,proteccion,guantes,mascarilla,lentes,seguridad', 'equipo de proteccion,guante anticorte,tapones auditivos', 7, 'v1.0', '2026-12-14 12:10:00', 1),
(3, '¿Qué hago ante un derrame de tinte o químicos?', 'Aísle la zona evitando el tránsito, use el kit antiderrames con sus EPP puestos y avise de inmediato a SST y al Jefe de Tintorería o Lavandería. Nunca limpie químicos desconocidos sin protección.', 'derrame,tinte,quimicos,tintoreria,lavanderia,sst', 'se derramo tinte,fuga quimica,liquido en piso', 7, 'v1.0', '2026-12-14 12:15:00', 1),
(1, '¿Cómo registro un incidente en el sistema?', 'Ingrese al apartado Incidencias en el menú lateral, seleccione el tipo de incidente, describa lo ocurrido con la prioridad correspondiente y envíe el formulario. El sistema asignará su proceso y mostrará el área responsable.', 'registrar,incidente,reportar,sistema,formulario', 'crear reporte,enviar incidencia,notificar problema', 6, 'v1.0', '2026-12-14 12:20:00', 1),
(1, '¿Qué hago si un pedido llega incompleto o con piezas faltantes?', 'Detenga el ingreso del lote afectado, registre la diferencia exacta de piezas por talla y comunique al Supervisor de Línea y a Planeamiento indicando el código PED correspondiente.', 'pedido,incompleto,piezas,faltantes,lote,planeamiento', 'faltan piezas,lote incompleto,no cuadra cantidad', 5, 'v1.0', '2026-12-14 12:25:00', 1),
(4, '¿Cómo reporto una falla eléctrica o poca iluminación en mi estación?', 'No manipule tableros ni cables expuestos. Informe al Supervisor de Línea y registre una incidencia para Mantenimiento y SST indicando el número de máquina o mesa afectada.', 'electrica,iluminacion,luz,tablero,cable,estacion', 'sin luz,corto circuito,lampara apagada,falla electrica', 4, 'v1.0', '2026-12-14 12:30:00', 1),
(2, '¿Qué hago si detecto manchas de aceite en tela tejida o estampada?', 'Separe el rollo o prenda afectada, marque la zona observada sin frotar la mancha y avise a Calidad y al responsable del área (Tejeduría o Estampado) para revisar lubricación de máquina.', 'manchas,aceite,tela,tejeduria,estampada,calidad', 'tela manchada,grasa en tela,rollo con aceite', 2, 'v1.0', '2026-12-14 12:35:00', 1),
(2, '¿Cómo procedo si falla el registro o color en estampado?', 'Detenga la impresión de la tanda, conserve la muestra defectuosa y avise al Coordinador de Estampado y Bordado para recalibrar pantallas, cabezal digital o temperatura de transfer.', 'estampado,registro,color,serigrafico,digital,transfer', 'estampado corrido,color diferente,desfase de impresion', 12, 'v1.0', '2026-12-14 12:40:00', 1),
(2, '¿Qué debo revisar antes de enviar prendas de costura a lavandería?', 'Verifique que las costuras críticas estén cerradas sin hilos sueltos, que el lote lleve su tarjeta de identificación y que el tipo de tela coincida con la receta de Tinte, Core o Nitrógeno.', 'costura,lavanderia,revisar,prendas,receta,lote', 'enviar a lavanderia,control pre lavado,preparar lote lavado', 13, 'v1.0', '2026-12-14 12:45:00', 1);

INSERT INTO pedidos (codigo, cliente, nombre_producto, descripcion_producto, etapa, ubicacion, cantidad_productos, avance, estado, fecha_inicio, fecha_entrega, verificado_supervisor, ultima_verificacion, fecha_actualizacion) VALUES
('PED-001', 'Lacoste', 'Polo Piqué Clásico L.12.12', 'Polo piqué 100% algodón Pima teñido en pieza, cuello rectilíneo y bordado en pecho.', 'Corte', 'Mesa de corte 2', 1800, 89, 'En proceso', '2026-12-08', '2026-12-20', 1, '2026-12-14 08:20:00', '2026-12-14 08:15:00'),
('PED-002', 'Patagonia', 'Camiseta Jersey Orgánico', 'Camiseta manga corta jersey 30/1 orgánico con estampado al agua.', 'Costura', 'Línea de costura A', 2400, 95, 'En proceso', '2026-12-05', '2026-12-18', 1, '2026-12-14 09:05:00', '2026-12-14 09:00:00'),
('PED-003', 'Lululemon', 'Hoodie French Terry Premium', 'Polera con capucha French Terry 320g lavado enzimático.', 'Acabados', 'Área de inspección', 1500, 85, 'En proceso', '2026-12-01', '2026-12-11', 1, '2026-12-14 09:35:00', '2026-12-14 09:30:00'),
('PED-004', 'Polo Ralph Lauren', 'Polo Interlock Mercerizado', 'Polo cuello camisero interlock mercerizado con bordado.', 'Acabados', 'Almacén de producto terminado', 3000, 100, 'Completado', '2026-12-01', '2026-12-15', 1, '2026-12-13 16:05:00', '2026-12-13 16:00:00'),
('PED-005', 'Vineyard Vines', 'Camiseta Estampada Costa', 'Camiseta jersey flameado con estampado serigráfico en espalda.', 'Estampado en Prenda', 'Línea Serigráfica - Pulpo 2', 1200, 10, 'Pausado', '2026-12-09', '2026-12-24', 0, NULL, '2026-12-14 07:45:00'),
('PED-006', 'Lululemon', 'Top Deportivo Seamless', 'Prenda técnica fibra reciclada y algodón peinado.', 'Materia Prima', 'Almacén de algodón e hilados', 3050, 92, 'En proceso', '2026-12-12', '2026-12-28', 1, '2026-12-14 07:35:00', '2026-12-14 07:30:00'),
('PED-007', 'Lacoste', 'Polo Listado Rayas Yarn-Dyed', 'Polo listado con hilo pre-teñido en tintorería de hilos.', 'Tintorería de Hilos', 'Planta de teñido de hilos - Tina 3', 1600, 95, 'En proceso', '2026-12-04', '2026-12-12', 0, NULL, '2026-12-14 08:00:00'),
('PED-008', 'Patagonia', 'Sweater Minijacquard', 'Tejido minijacquard de algodón orgánico certificado.', 'Tejeduría', 'Sala Circular / Minijacquard - Máquina 12', 2800, 98, 'En proceso', '2026-12-10', '2026-12-25', 1, '2026-12-14 08:25:00', '2026-12-14 08:20:00'),
('PED-009', 'Polo Ralph Lauren', 'Chaqueta Piqué Reactivo', 'Chaqueta deportiva teñida en jet con acabado suave.', 'Tintorería', 'Área de teñido de tela - Jet 4', 2100, 85, 'En proceso', '2026-12-09', '2026-12-23', 0, NULL, '2026-12-14 08:40:00'),
('PED-010', 'Vineyard Vines', 'Camisa Resort Sublimada', 'Tela estampada en sublimación digital full print.', 'Estampado en Tela', 'Estampado Digital (Reactivo / Sublimación)', 1350, 91, 'En proceso', '2026-12-10', '2026-12-22', 0, NULL, '2026-12-14 09:05:00'),
('PED-011', 'Lululemon', 'Sudadera Bordada Studio', 'Sudadera con aplicación bordado y transfer térmico.', 'Bordado & Transfer', 'Módulo de bordado computarizado 2', 950, 89, 'En proceso', '2026-12-09', '2026-12-21', 1, '2026-12-14 09:25:00', '2026-12-14 09:20:00'),
('PED-012', 'Lacoste', 'Polo Serigráfico Edición', 'Polo cuello redondo con serigrafía en pecho.', 'Estampado en Prenda', 'Línea Serigráfica - Pulpo 1', 1100, 88, 'En proceso', '2026-12-08', '2026-12-19', 0, NULL, '2026-12-14 09:35:00'),
('PED-013', 'Patagonia', 'Pantalón Jogger Nitrógeno', 'Jogger French Terry con lavado ecológico Nitrógeno/Core.', 'Lavandería', 'Lavandería industrial - Ciclo Nitrógeno / Core', 1950, 88, 'En proceso', '2026-12-06', '2026-12-17', 1, '2026-12-14 10:05:00', '2026-12-14 10:00:00'),
('PED-014', 'Polo Ralph Lauren', 'Camisa Oxford Vaporizada', 'Camisa algodón peinado con planchado y empaque final.', 'Acabados', 'Línea de acabados, vaporizado y empaque', 2600, 96, 'En proceso', '2026-12-05', '2026-12-16', 1, '2026-12-14 10:35:00', '2026-12-14 10:30:00');

INSERT INTO incidencias (tipo, descripcion, palabras_clave, responsable_id, prioridad, estado, fecha_registro) VALUES
('Falla de máquina', 'La máquina se detiene, no enciende o presenta funcionamiento anormal.', 'maquina,averiada,no enciende,detenida,falla', 1, 'alta', 'Activo', '2026-12-01 08:00:00'),
('Defecto de calidad', 'Prendas con medidas, costuras o acabado fuera de especificación.', 'defecto,medidas,costuras,acabado,rechazo', 2, 'media', 'Activo', '2026-12-01 08:00:00'),
('Falta de material', 'No hay tela, hilos o insumos necesarios para continuar la orden.', 'tela,hilos,insumos,avios,sin material', 7, 'alta', 'Activo', '2026-12-01 08:00:00'),
('Retraso en producción', 'La orden presenta atraso frente al plan programado.', 'atraso,plan,meta,cuota,produccion', 4, 'media', 'Activo', '2026-12-01 08:00:00'),
('Accidente o riesgo de seguridad', 'Evento o condición que puede afectar la integridad del personal.', 'accidente,riesgo,seguridad,lesion', 6, 'alta', 'Activo', '2026-12-01 08:00:00'),
('Fallas en maquinaria y calibración', 'Rotura constante de hilos o agujas, puntadas saltadas, desajuste de tensión en máquinas de costura o remalle y falta de mantenimiento preventivo o repuestos a tiempo.', 'hilos,agujas,puntadas,tension,calibracion,mantenimiento,repuestos,remalle', 1, 'alta', 'Activo', '2026-12-14 08:00:00'),
('Problemas con materia prima', 'Variaciones de tono entre lotes de tintorería, encogimiento irregular del tejido de punto, rollos con fallas de origen o hilos de baja resistencia que frenan el ritmo del operario.', 'tono,lotes,tintoreria,encogimiento,rollos,hilos,resistencia,materia prima', 2, 'alta', 'Activo', '2026-12-14 08:05:00'),
('Reprocesos y cuellos de botella', 'Piezas cortadas con medidas desfasadas, desbalanceo en las líneas de costura, tiempos muertos esperando alimentación de piezas y acumulación de prendas para compostura o retrabajo.', 'reproceso,cuello de botella,medidas desfasadas,desbalanceo,tiempos muertos,compostura,retrabajo', 3, 'media', 'Activo', '2026-12-14 08:10:00'),
('Lesiones ergonómicas', 'Fatiga muscular, tendinitis y dolores lumbares o cervicales por movimientos repetitivos y posturas forzadas sostenidas durante todo el turno.', 'tendinitis,dolor lumbar,cervical,fatiga,ergonomia,postura,lesion', 6, 'alta', 'Activo', '2026-12-14 08:15:00'),
('Accidentes mecánicos leves', 'Pinchazos con agujas, cortes superficiales en el área de corte o acabado manual y atrapamientos por falta o mal uso de guardas de seguridad.', 'pinchazo,aguja,corte,atrapamiento,guardas,accidente', 6, 'alta', 'Activo', '2026-12-14 08:20:00'),
('Condiciones ambientales', 'Exposición continua a pelusa o microfibras textiles, ruido de maquinaria, calor o vapor en tintorería y planchado, e iluminación insuficiente en estaciones de inspección.', 'pelusa,microfibras,ruido,calor,vapor,iluminacion,poca luz,luz,polvo,inspeccion', 6, 'media', 'Activo', '2026-12-14 08:25:00'),
('Presión por metas y eficiencia', 'Dificultad para alcanzar cuotas diarias cuando cambian frecuentemente de estilo o modelo, o cuando ocurren paradas de máquina no imputables al operario.', 'cuotas,metas,eficiencia,estilo,modelo,curva de aprendizaje,paradas', 4, 'media', 'Activo', '2026-12-14 08:30:00'),
('Falta de orden y abastecimiento', 'Demoras en la entrega de avíos como etiquetas, botones e hilos, o desorden en pasillos y estaciones de trabajo.', 'avios,etiquetas,botones,hilos,desorden,pasillos,abastecimiento', 7, 'media', 'Activo', '2026-12-14 08:35:00'),
('Canales de reporte', 'La empresa cuenta con el Procedimiento de quejas y denuncias de Textil del Valle y con supervisiones de seguridad industrial fiscalizadas por Sunafil para canalizar reclamos operativos, laborales o de seguridad.', 'quejas,denuncias,reclamos,sunafil,seguridad industrial,reporte', 6, 'media', 'Activo', '2026-12-14 08:40:00'),
('Falla en tejeduría o rotura de tejido', 'Agujas rotas, fallas de listado, desajuste de galga o defectos en máquinas Circular, Listados, Minijacquard, Rectilíneo o Rec. Jacquard.', 'tejeduria,circular,listados,minijacquard,rectilineo,jacquard,tejido,galga', 8, 'alta', 'Activo', '2026-12-14 08:45:00'),
('Desviación en tintorería o teñido de hilos', 'Diferencia de tono en tintorería de tela o tintorería de hilos, manchas de colorante o problemas de solidez en lote.', 'tintoreria,hilos,tono,colorante,tenido,solidez,jet', 9, 'alta', 'Activo', '2026-12-14 08:50:00'),
('Defecto en estampado, bordado o transfer', 'Desfase de registro en estampado digital (reactivo/sublimación), serigráfico en prenda o fallas de puntada en bordado & transfer.', 'estampado,digital,reactivo,sublimacion,serigrafico,bordado,transfer', 10, 'media', 'Activo', '2026-12-14 08:55:00'),
('Incidencia en lavandería industrial', 'Desviación en tratamientos de Tinte para ropa, Core o Nitrógeno, manchas de lavado o variación dimensional post-lavado.', 'lavanderia,tinte para ropa,core,nitrogeno,lavado,encogimiento', 11, 'media', 'Activo', '2026-12-14 09:00:00'),
('Observación en acabados finales', 'Prendas con arrugas de planchado/vaporizado, errores de etiquetado o empaque incompleto en etapa de Acabados.', 'acabados,planchado,vaporizado,etiquetado,empaque', 12, 'media', 'Activo', '2026-12-14 09:05:00');

INSERT INTO procesos (codigo, orden, nombre, tipo, modalidades, etapa_anterior, etapa_siguiente, descripcion, activo) VALUES
('PROC-01', 1, 'Materia Prima', 'principal', 'Algodón, fibras e hilados', NULL, 'Tejeduría / Tintorería de Hilos', 'Recepción, clasificación y control inicial de fibras e hilados antes de ingresar a tejeduría o teñido de hilos.', 1),
('PROC-01B', 2, 'Tintorería de Hilos', 'subproceso', 'Teñido previo de hilados', 'Materia Prima', 'Tejeduría', 'Subproceso opcional entre Materia Prima y Tejeduría para el teñido de hilos requeridos en tejidos con diseño o listados.', 1),
('PROC-02', 3, 'Tejeduría', 'principal', 'Circular, Listados, Minijacquard, Rectilíneo, Rec. Jacquard', 'Materia Prima / Tintorería de Hilos', 'Tintorería', 'Transformación del hilo en tela cruda o piezas rectilíneas mediante máquinas circulares y rectilíneas.', 1),
('PROC-03', 4, 'Tintorería', 'principal', 'Teñido de tela en lote', 'Tejeduría', 'Corte / Estampado en Tela', 'Teñido, blanqueo y estabilización de tono en rollos de tela provenientes de Tejeduría.', 1),
('PROC-03B', 5, 'Estampado en Tela', 'subproceso', 'Digital: Reactivo, Sublimación', 'Tintorería', 'Corte', 'Subproceso entre Tintorería y Corte para estampación digital reactiva o por sublimación sobre tela.', 1),
('PROC-04', 6, 'Corte', 'principal', 'Tendido, tizado y corte', 'Tintorería / Estampado en Tela', 'Costura / Bordado & Transfer / Estampado en Prenda', 'Tendido, trazo y corte de piezas de tela según orden de producción y molde aprobado.', 1),
('PROC-04B', 7, 'Bordado & Transfer', 'subproceso', 'Bordado industrial y aplicación transfer', 'Corte', 'Costura', 'Subproceso entre Corte y Costura para bordado y transferencia térmica sobre piezas cortadas.', 1),
('PROC-04C', 8, 'Estampado en Prenda', 'subproceso', 'Serigráfico', 'Corte', 'Costura', 'Subproceso entre Corte y Costura para estampado serigráfico de piezas antes del ensamblaje.', 1),
('PROC-05', 9, 'Costura', 'principal', 'Ensamblaje en línea de confección', 'Corte / Bordado & Transfer / Estampado en Prenda', 'Acabados / Lavandería', 'Confección y unión de piezas para formar la prenda terminada según hoja de operaciones.', 1),
('PROC-05B', 10, 'Lavandería', 'subproceso', 'Tinte para ropa, Core, Nitrógeno', 'Costura', 'Acabados', 'Subproceso entre Costura y Acabados para teñido de prenda, proceso Core y tratamientos con Nitrógeno.', 1),
('PROC-06', 11, 'Acabados', 'principal', 'Vaporizado, planchado, inspección y empaque', 'Costura / Lavandería', NULL, 'Etapa final de acabado, control final de calidad, etiquetado y empaque para despacho.', 1);

INSERT INTO operarios_proceso (proceso_id, pedido_id, codigo_operario, nombre, dni, telefono, puesto, maquina_estacion, especialidad, turno, unidades_asignadas, unidades_realizadas, estado, fecha_ingreso, observaciones, verificado_supervisor, fecha_verificacion) VALUES
(1, 6, 'OP-101', 'Jorge Quispe', '45218930', '987110101', 'Recepción e inspección de hilados', 'Muelle de recepción 1', 'Control de hilado', 'Mañana', 1850, 1850, 'En labor', '2024-03-10', 'Certificado en muestreo de algodón', 1, '2026-12-14 07:40:00'),
(1, 6, 'OP-102', 'Rosa Mendoza', '46892011', '987110102', 'Clasificación de fibras e inventario', 'Almacén fibras B', 'Inventario textil', 'Mañana', 1200, 950, 'En labor', '2024-07-15', 'Encargada de lotes crudos', 0, NULL),
(2, 7, 'OP-103', 'Luis Paredes', '43901234', '987110103', 'Operario de tina de hilos', 'Tina de hilos 3', 'Teñido reactivo hilo', 'Mañana', 900, 1020, 'En labor', '2023-11-02', 'EPP químico completo', 1, '2026-12-14 08:10:00'),
(2, 7, 'OP-104', 'Elena Huamán', '47123456', '987110104', 'Control de bobinas teñidas', 'Secadora centrífuga 2', 'Igualación de tono', 'Tarde', 700, 500, 'En labor', '2025-01-20', 'Turno tarde', 0, NULL),
(3, 8, 'OP-105', 'Marco Chávez', '44556677', '987110105', 'Tejedor Circular / Minijacquard', 'Máquina Circular 12', 'Tejido Circular y Minijacquard', 'Mañana', 1600, 1550, 'En labor', '2022-09-05', 'Especialista en galga fina', 1, '2026-12-14 08:30:00'),
(3, 8, 'OP-106', 'Silvia Rojas', '48223344', '987110106', 'Tejedora Rectilíneo / Listados', 'Telar Rectilíneo 4', 'Rectilíneo y Listados', 'Mañana', 1200, 1190, 'En labor', '2024-04-12', 'Cuellos y puños', 0, NULL),
(4, 9, 'OP-107', 'Pedro Torres', '42889900', '987110107', 'Operario de Jet de teñido', 'Jet de teñido 4', 'Teñido en lote', 'Mañana', 1300, 980, 'En labor', '2023-06-18', 'Control de temperatura y pH', 1, '2026-12-14 08:45:00'),
(4, 9, 'OP-108', 'Carla Vargas', '49112233', '987110108', 'Control de matiz y receta', 'Laboratorio tintorería', 'Colorimetría', 'Tarde', 800, 800, 'En labor', '2025-02-10', 'Verificación de solidez', 0, NULL),
(5, 10, 'OP-109', 'Diego Salazar', '45667788', '987110109', 'Operador Digital Reactivo', 'Plotter Digital 1', 'Estampado Digital Reactivo', 'Mañana', 750, 810, 'En labor', '2024-08-01', 'Calibración de cabezales', 1, '2026-12-14 09:10:00'),
(5, 10, 'OP-110', 'Nadia Flores', '47889911', '987110110', 'Operadora Sublimación', 'Calandra Sublimación 2', 'Sublimación', 'Mañana', 600, 420, 'En labor', '2024-10-14', 'Control de transferencia térmica', 0, NULL),
(6, 1, 'OP-111', 'Ana Operaria', '46123987', '987110111', 'Cortadora Mesa 2', 'Mesa de corte 2', 'Corte con cuchilla vertical', 'Mañana', 1000, 1120, 'En labor', '2023-05-08', 'Capacitada en guante anticorte', 1, '2026-12-14 08:20:00'),
(6, 1, 'OP-112', 'Hugo Ramírez', '44987654', '987110112', 'Tendido y tizado automático', 'Tendedora automática 1', 'Tendido y tizado CAD', 'Mañana', 800, 480, 'En labor', '2024-01-22', 'Verificación de sentido de hilo', 1, '2026-12-14 08:22:00'),
(7, 11, 'OP-113', 'Sofía Castro', '48554433', '987110113', 'Bordadora computarizada', 'Bordadora 12 cabezales 2', 'Bordado industrial', 'Mañana', 550, 490, 'En labor', '2023-09-12', 'Control de tensión de hilo', 1, '2026-12-14 09:25:00'),
(7, 11, 'OP-114', 'Raúl León', '45332211', '987110114', 'Aplicación de transfer térmico', 'Prensa térmica 3', 'Transfer térmico', 'Mañana', 400, 360, 'En labor', '2025-03-03', 'Control de presión y tiempo', 0, NULL),
(8, 12, 'OP-115', 'Daniela Ortiz', '49445566', '987110115', 'Estampadora Serigráfica - Pulpo 1', 'Pulpo serigráfico 1', 'Serigrafía', 'Mañana', 650, 520, 'En labor', '2024-02-14', 'Registro multicolor', 0, NULL),
(8, 12, 'OP-116', 'Kevin Díaz', '47665544', '987110116', 'Secado y curado de tintas', 'Horno túnel 1', 'Curado serigráfico', 'Tarde', 450, 450, 'En labor', '2025-04-01', 'Control de temperatura de curado', 0, NULL),
(9, 2, 'OP-117', 'María Ramos', '43119988', '987110117', 'Costurera Recta / Remalle Línea A', 'Línea de costura A - Est. 4', 'Recta y Remalle', 'Mañana', 1200, 1340, 'En labor', '2022-11-19', 'Alta eficiencia en polo piqué', 1, '2026-12-14 09:15:00'),
(9, 2, 'OP-118', 'José Navarro', '44778899', '987110118', 'Recubridora y unión de hombros', 'Línea de costura A - Est. 7', 'Recubierto', 'Mañana', 1200, 950, 'En labor', '2023-08-25', 'Control de puntadas por pulgada', 1, '2026-12-14 09:18:00'),
(10, 13, 'OP-119', 'Renato Silva', '45887766', '987110119', 'Operario Ciclo Nitrógeno / Core', 'Lavadora industrial 5', 'Tratamiento Nitrógeno y Core', 'Mañana', 1100, 1100, 'En labor', '2024-05-06', 'Control de dosificación', 1, '2026-12-14 10:10:00'),
(10, 13, 'OP-120', 'Patricia Cruz', '48990011', '987110120', 'Tinte para ropa y descarga', 'Lavadora teñido prenda 2', 'Tinte para ropa', 'Tarde', 850, 620, 'En labor', '2024-11-11', 'Verificación de receta por lote', 0, NULL),
(11, 14, 'OP-121', 'Valeria Peña', '46778811', '987110121', 'Vaporizado y planchado final', 'Mesa de vaporizado 3', 'Vaporizado y planchado', 'Mañana', 1400, 1520, 'En labor', '2023-10-04', 'Control de medidas finales', 1, '2026-12-14 10:35:00'),
(11, 14, 'OP-122', 'Óscar Medina', '47998877', '987110122', 'Etiquetado y empaque final', 'Estación empaque 1', 'Etiquetado y embalaje', 'Mañana', 1200, 980, 'En labor', '2024-06-15', 'Verificación de código de barras', 1, '2026-12-14 10:38:00');

INSERT INTO reportes_incidencias (usuario_id, proceso_id, pedido_id, incidencia_id, titulo, descripcion, prioridad, estado, fecha_reporte) VALUES
(1, 6, 1, 1, 'Cuchilla con desgaste en Mesa de corte 2', 'Se observa pérdida de filo al cortar tejido grueso en el lote PED-001.', 'alta', 'En atención', '2026-12-14 09:15:00'),
(1, 8, 5, 3, 'Falta de tinta blanca en Pulpo 2', 'Pedido PED-005 detenido temporalmente por reposición de tinta serigráfica.', 'alta', 'Reportado', '2026-12-14 10:20:00'),
(1, 4, 9, 11, 'Variación ligera de tono en Jet 4', 'Se solicitó ajuste de receta para el lote PED-009 en Tintorería.', 'media', 'En atención', '2026-12-14 11:05:00');

INSERT INTO pedido_ruta (pedido_id, proceso_id, orden_ruta, estado_etapa, cantidad_programada, cantidad_procesada, area_responsable, fecha_inicio_etapa, fecha_fin_etapa, observacion) VALUES
(1, 1, 1, 'terminado', 1800, 1800, 'Abastecimiento', '2026-12-08 07:00:00', '2026-12-09 14:00:00', 'Algodón Pima verificado'),
(1, 3, 2, 'terminado', 1800, 1800, 'Tejeduría', '2026-12-09 15:00:00', '2026-12-11 18:00:00', 'Tejido piqué completado'),
(1, 4, 3, 'terminado', 1800, 1800, 'Tintorería', '2026-12-12 06:00:00', '2026-12-13 20:00:00', 'Tono aprobado por Calidad'),
(1, 6, 4, 'en_proceso', 1800, 1600, 'Producción', '2026-12-14 06:00:00', NULL, 'Corte en Mesa 2'),
(1, 7, 5, 'pendiente', 1800, 0, 'Estampado y Bordado', NULL, NULL, 'Bordado cocodrilo'),
(1, 9, 6, 'pendiente', 1800, 0, 'Producción', NULL, NULL, 'Ensamblaje Línea A'),
(1, 11, 7, 'pendiente', 1800, 0, 'Acabados', NULL, NULL, 'Vaporizado y empaque'),

(2, 1, 1, 'terminado', 2400, 2400, 'Abastecimiento', '2026-12-05 08:00:00', '2026-12-06 12:00:00', NULL),
(2, 3, 2, 'terminado', 2400, 2400, 'Tejeduría', '2026-12-06 14:00:00', '2026-12-09 16:00:00', NULL),
(2, 4, 3, 'terminado', 2400, 2400, 'Tintorería', '2026-12-09 18:00:00', '2026-12-11 15:00:00', NULL),
(2, 6, 4, 'terminado', 2400, 2400, 'Producción', '2026-12-11 16:00:00', '2026-12-13 10:00:00', NULL),
(2, 9, 5, 'en_proceso', 2400, 2290, 'Producción', '2026-12-13 11:00:00', NULL, 'Línea A'),
(2, 11, 6, 'pendiente', 2400, 0, 'Acabados', NULL, NULL, NULL),

(3, 6, 1, 'terminado', 1500, 1500, 'Producción', '2026-12-02 06:00:00', '2026-12-05 18:00:00', NULL),
(3, 9, 2, 'terminado', 1500, 1500, 'Producción', '2026-12-06 06:00:00', '2026-12-10 18:00:00', NULL),
(3, 10, 3, 'terminado', 1500, 1500, 'Lavandería', '2026-12-11 06:00:00', '2026-12-13 12:00:00', NULL),
(3, 11, 4, 'en_proceso', 1500, 1275, 'Acabados', '2026-12-13 14:00:00', NULL, 'Inspección final'),

(4, 1, 1, 'terminado', 3000, 3000, 'Abastecimiento', '2026-12-01 07:00:00', '2026-12-02 12:00:00', NULL),
(4, 6, 2, 'terminado', 3000, 3000, 'Producción', '2026-12-03 06:00:00', '2026-12-06 18:00:00', NULL),
(4, 9, 3, 'terminado', 3000, 3000, 'Producción', '2026-12-07 06:00:00', '2026-12-11 18:00:00', NULL),
(4, 11, 4, 'terminado', 3000, 3000, 'Acabados', '2026-12-12 06:00:00', '2026-12-13 16:00:00', 'Listo para despacho'),

(5, 1, 1, 'terminado', 1200, 1200, 'Abastecimiento', '2026-12-09 07:00:00', '2026-12-10 15:00:00', NULL),
(5, 6, 2, 'terminado', 1200, 1200, 'Producción', '2026-12-11 06:00:00', '2026-12-13 18:00:00', NULL),
(5, 8, 3, 'detenido', 1200, 120, 'Estampado y Bordado', '2026-12-14 06:00:00', NULL, 'Detenido por falta de tinta blanca'),
(5, 9, 4, 'pendiente', 1200, 0, 'Producción', NULL, NULL, NULL),
(5, 11, 5, 'pendiente', 1200, 0, 'Acabados', NULL, NULL, NULL),

(7, 1, 1, 'terminado', 1600, 1600, 'Abastecimiento', '2026-12-04 07:00:00', '2026-12-05 16:00:00', NULL),
(7, 2, 2, 'en_proceso', 1600, 1520, 'Tintorería', '2026-12-06 06:00:00', NULL, 'Teñido de hilos en Tina 3'),
(7, 3, 3, 'pendiente', 1600, 0, 'Tejeduría', NULL, NULL, NULL),
(7, 9, 4, 'pendiente', 1600, 0, 'Producción', NULL, NULL, NULL),

(8, 1, 1, 'terminado', 2800, 2800, 'Abastecimiento', '2026-12-10 07:00:00', '2026-12-11 14:00:00', NULL),
(8, 3, 2, 'en_proceso', 2800, 2740, 'Tejeduría', '2026-12-11 15:00:00', NULL, 'Máquina 12'),
(8, 9, 3, 'pendiente', 2800, 0, 'Producción', NULL, NULL, NULL),
(8, 11, 4, 'pendiente', 2800, 0, 'Acabados', NULL, NULL, NULL),

(9, 3, 1, 'terminado', 2100, 2100, 'Tejeduría', '2026-12-09 06:00:00', '2026-12-11 18:00:00', NULL),
(9, 4, 2, 'en_proceso', 2100, 1780, 'Tintorería', '2026-12-12 06:00:00', NULL, 'Ajuste de tono en Jet 4'),
(9, 6, 3, 'pendiente', 2100, 0, 'Producción', NULL, NULL, NULL),
(9, 9, 4, 'pendiente', 2100, 0, 'Producción', NULL, NULL, NULL);

INSERT INTO notificaciones (usuario_destino_id, reporte_id, mensaje, leida, fecha_creacion) VALUES
(2, 1, 'Nuevo incidente en Corte: Cuchilla con desgaste en Mesa de corte 2 (Prioridad: alta)', 0, '2026-12-14 09:15:00');

INSERT INTO turnos_produccion (nombre, horario, hora_inicio, hora_fin, meta_prendas, prendas_realizadas, avance_pct, activo, ultimo_reinicio, actualizado_por) VALUES
('Mañana', '6:00 AM - 2:00 PM', '06:00:00', '14:00:00', 25000, 20000, 80, 0, '2026-12-14 06:00:00', 3),
('Tarde', '2:00 PM - 10:00 PM', '14:00:00', '22:00:00', 21700, 20000, 92, 1, '2026-12-14 14:00:00', 3),
('Noche', '10:00 PM - 6:00 AM', '22:00:00', '06:00:00', 18000, 16020, 89, 0, '2026-12-13 22:00:00', 3);

INSERT INTO resumen_turno_dia (fecha, turno_id, meta_prendas, prendas_realizadas, avance_pct) VALUES
(CURDATE(), 1, 25000, 20000, 80),
(CURDATE(), 2, 21700, 20000, 92),
(CURDATE(), 3, 18000, 16020, 89),
(DATE_SUB(CURDATE(), INTERVAL 1 DAY), 1, 25000, 21250, 85),
(DATE_SUB(CURDATE(), INTERVAL 1 DAY), 2, 22000, 20240, 92),
(DATE_SUB(CURDATE(), INTERVAL 1 DAY), 3, 18000, 15120, 84),
(DATE_SUB(CURDATE(), INTERVAL 7 DAY), 1, 24000, 18240, 76),
(DATE_SUB(CURDATE(), INTERVAL 7 DAY), 2, 21000, 18480, 88),
(DATE_SUB(CURDATE(), INTERVAL 7 DAY), 3, 18000, 14580, 81);

INSERT INTO avance_turno_proceso (fecha, turno_id, proceso_id, avance_pct) VALUES
(CURDATE(), 1, 3, 82), (CURDATE(), 1, 4, 78), (CURDATE(), 1, 6, 80), (CURDATE(), 1, 9, 81), (CURDATE(), 1, 10, 77), (CURDATE(), 1, 11, 82),
(CURDATE(), 2, 3, 98), (CURDATE(), 2, 4, 85), (CURDATE(), 2, 6, 89), (CURDATE(), 2, 9, 95), (CURDATE(), 2, 10, 88), (CURDATE(), 2, 11, 96),
(CURDATE(), 3, 3, 90), (CURDATE(), 3, 4, 87), (CURDATE(), 3, 6, 89), (CURDATE(), 3, 9, 91), (CURDATE(), 3, 10, 86), (CURDATE(), 3, 11, 90),
(DATE_SUB(CURDATE(), INTERVAL 1 DAY), 1, 3, 86), (DATE_SUB(CURDATE(), INTERVAL 1 DAY), 1, 4, 84), (DATE_SUB(CURDATE(), INTERVAL 1 DAY), 1, 6, 85), (DATE_SUB(CURDATE(), INTERVAL 1 DAY), 1, 9, 87), (DATE_SUB(CURDATE(), INTERVAL 1 DAY), 1, 10, 83), (DATE_SUB(CURDATE(), INTERVAL 1 DAY), 1, 11, 85),
(DATE_SUB(CURDATE(), INTERVAL 1 DAY), 2, 3, 93), (DATE_SUB(CURDATE(), INTERVAL 1 DAY), 2, 4, 90), (DATE_SUB(CURDATE(), INTERVAL 1 DAY), 2, 6, 92), (DATE_SUB(CURDATE(), INTERVAL 1 DAY), 2, 9, 94), (DATE_SUB(CURDATE(), INTERVAL 1 DAY), 2, 10, 91), (DATE_SUB(CURDATE(), INTERVAL 1 DAY), 2, 11, 92),
(DATE_SUB(CURDATE(), INTERVAL 1 DAY), 3, 3, 85), (DATE_SUB(CURDATE(), INTERVAL 1 DAY), 3, 4, 82), (DATE_SUB(CURDATE(), INTERVAL 1 DAY), 3, 6, 84), (DATE_SUB(CURDATE(), INTERVAL 1 DAY), 3, 9, 86), (DATE_SUB(CURDATE(), INTERVAL 1 DAY), 3, 10, 83), (DATE_SUB(CURDATE(), INTERVAL 1 DAY), 3, 11, 84),
(DATE_SUB(CURDATE(), INTERVAL 7 DAY), 1, 3, 78), (DATE_SUB(CURDATE(), INTERVAL 7 DAY), 1, 4, 74), (DATE_SUB(CURDATE(), INTERVAL 7 DAY), 1, 6, 76), (DATE_SUB(CURDATE(), INTERVAL 7 DAY), 1, 9, 77), (DATE_SUB(CURDATE(), INTERVAL 7 DAY), 1, 10, 75), (DATE_SUB(CURDATE(), INTERVAL 7 DAY), 1, 11, 76),
(DATE_SUB(CURDATE(), INTERVAL 7 DAY), 2, 3, 90), (DATE_SUB(CURDATE(), INTERVAL 7 DAY), 2, 4, 86), (DATE_SUB(CURDATE(), INTERVAL 7 DAY), 2, 6, 88), (DATE_SUB(CURDATE(), INTERVAL 7 DAY), 2, 9, 89), (DATE_SUB(CURDATE(), INTERVAL 7 DAY), 2, 10, 87), (DATE_SUB(CURDATE(), INTERVAL 7 DAY), 2, 11, 88),
(DATE_SUB(CURDATE(), INTERVAL 7 DAY), 3, 3, 83), (DATE_SUB(CURDATE(), INTERVAL 7 DAY), 3, 4, 79), (DATE_SUB(CURDATE(), INTERVAL 7 DAY), 3, 6, 81), (DATE_SUB(CURDATE(), INTERVAL 7 DAY), 3, 9, 82), (DATE_SUB(CURDATE(), INTERVAL 7 DAY), 3, 10, 80), (DATE_SUB(CURDATE(), INTERVAL 7 DAY), 3, 11, 81);
