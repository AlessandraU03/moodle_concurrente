/**
 * JavaScript para Gestión Moodle - VERSIÓN CORREGIDA FINAL
 * public/js/gestion.js
 */

$(document).ready(function() {
    console.log("✅ gestion.js cargado correctamente");
    
    // Cuando se selecciona un programa
    $('#programa').change(function() {
        const programaId = $(this).val();
        console.log("📌 Programa seleccionado:", programaId);
        
        if (programaId) {
            $('#cuatrimestre').prop('disabled', false);
            
            $.ajax({
                url: '../api/get_cuatrimestres.php',
                method: 'POST',
                dataType: 'json',
                data: { programa_id: programaId },
                success: function(data) {
                    console.log("📥 Cuatrimestres recibidos:", data);
                    
                    if (data.success) {
                        let options = '<option value="">Seleccione un cuatrimestre...</option>';
                        
                        // Solo cuatrimestres impares
                        for (let i = 1; i <= data.cuatrimestres; i++) {
                           
                                options += `<option value="${i}">Cuatrimestre ${i}</option>`;
                            
                        }
                        
                        $('#cuatrimestre').html(options);
                    } else {
                        alert('Error: ' + (data.error || 'No se pudo cargar los cuatrimestres'));
                    }
                },
                error: function(xhr, status, error) {
                    console.error('❌ Error en AJAX:', error);
                    console.error('Response:', xhr.responseText);
                    alert('Error al cargar los cuatrimestres');
                }
            });
        } else {
            $('#cuatrimestre').prop('disabled', true).html('<option value="">Seleccione programa primero...</option>');
            $('#materias-container').hide();
        }
    });
    
    // Cuando se selecciona un cuatrimestre
    $('#cuatrimestre').change(function() {
        const cuatrimestre = $(this).val();
        const programaId = $('#programa').val();
        
        console.log("📌 Cuatrimestre seleccionado:", cuatrimestre);
        
        if (cuatrimestre && programaId) {
            cargarMaterias(programaId, cuatrimestre);
        } else {
            $('#materias-container').hide();
        }
    });
});

/**
 * Cargar materias del cuatrimestre
 */
function cargarMaterias(programaId, cuatrimestre) {
    console.log("🔥 cargarMaterias() - Inicio", {programaId, cuatrimestre});

    $('#loading').show();
    $('#materias-container').hide();

    $.ajax({
        url: '../api/get_materias.php',
        type: 'POST',
        dataType: 'json',
        data: {
            programa_id: programaId,
            cuatrimestre: cuatrimestre
        },
        success: function(data) {
            console.log("📦 RESPUESTA COMPLETA DE LA API:");
            console.log(JSON.stringify(data, null, 2));

            $('#loading').hide();

            if (!data) {
                console.error("❌ Respuesta vacía del servidor");
                mostrarError('Respuesta vacía del servidor');
                return;
            }

            if (!data.success) {
                console.error("❌ API retornó error:", data.error);
                mostrarError(data.error || 'Error desconocido');
                return;
            }

            if (!data.materias || data.materias.length === 0) {
                console.warn("⚠️ No hay materias para este cuatrimestre");
                mostrarAdvertencia('No hay materias registradas para este cuatrimestre');
                return;
            }

            // Contar total de grupos
            let totalGrupos = 0;
            data.materias.forEach(m => {
                if (m.grupos && Array.isArray(m.grupos)) {
                    totalGrupos += m.grupos.length;
                }
            });

            console.log(`✅ Materias encontradas: ${data.materias.length}, Total grupos: ${totalGrupos}`);

            $('#info-cuatrimestre').text(
                `Cuatrimestre ${cuatrimestre} - ${data.materias.length} materias - ${totalGrupos} grupos`
            );

            let html = '';
            let gruposGenerados = 0;

            data.materias.forEach((materia, idx) => {
                console.log(`\n📘 MATERIA ${idx + 1}/${data.materias.length}:`, {
                    nombre: materia.asignatura_nombre,
                    codigo: materia.asignatura_codigo,
                    grupos: materia.grupos ? materia.grupos.length : 0
                });

                if (!materia.grupos || !Array.isArray(materia.grupos) || materia.grupos.length === 0) {
                    console.warn(`  ⚠️ Materia sin grupos:`, materia);
                    return;
                }

                materia.grupos.forEach((grupo, gIdx) => {
                    console.log(`  ➡ GRUPO ${gIdx + 1}:`, {
                        id: grupo.grupo_id,
                        nombre: grupo.grupo_nombre,
                        docente: grupo.docente_nombre,
                        alumnos: grupo.total_alumnos
                    });
                    
                    html += generarCardMateria(materia, grupo);
                    gruposGenerados++;
                });
            });

            console.log(`\n✅ Tarjetas generadas: ${gruposGenerados}`);

            if (html === '') {
                mostrarAdvertencia('No se pudieron generar las tarjetas de grupos');
            } else {
                $('#materias-list').html(html);
                $('#materias-container').show();
            }
        },

        error: function(xhr, status, error) {
            console.error("❌ Error AJAX:", {
                status: status,
                error: error,
                responseText: xhr.responseText
            });
            $('#loading').hide();
            mostrarError(`Error AJAX: ${error}`);
        }
    });
}

/**
 * Generar tarjeta de materia - VERSIÓN SIMPLIFICADA Y ROBUSTA
 */
function generarCardMateria(materia, grupo) {
    // Validar y extraer datos con valores por defecto
    const asignaturaNombre = materia.asignatura_nombre || 'Sin nombre';
    const asignaturaCodigo = materia.asignatura_codigo || 'XXX';
    const grupoNombre = grupo.grupo_nombre || 'Sin grupo';
    const docenteNombre = grupo.docente_nombre || 'Sin docente';
    const docenteEmail = grupo.docente_email || 'sin@email.com';
    const totalAlumnos = grupo.total_alumnos || 0;
    const grupoId = grupo.grupo_id || 0;
    
    const shortname = `${asignaturaCodigo}-${grupoNombre}`;
    const sincronizado = grupo.moodle_course_id ? '✅ Sí' : '❌ No';
    
    console.log(`  🎨 Generando card: ${asignaturaNombre} - Grupo ${grupoNombre}`);
    
    return `
        <div class="materia-card">
            <h5>
                <i class="fas fa-book"></i> ${asignaturaNombre}
            </h5>
            <div class="mb-3">
                <span class="badge badge-custom">${asignaturaCodigo}</span>
                <span class="badge bg-info">Grupo ${grupoNombre}</span>
                <span class="badge ${grupo.moodle_course_id ? 'bg-success' : 'bg-secondary'}">
                    ${sincronizado}
                </span>
            </div>
            <p>
                <strong>👨‍🏫 Docente:</strong> ${docenteNombre}<br>
                <strong>📧 Email:</strong> ${docenteEmail}<br>
                <strong>🎓 Alumnos matriculados:</strong> ${totalAlumnos}<br>
                <strong>🔗 Shortname:</strong> <code>${shortname}</code>
            </p>

            <div class="action-buttons">
                <button class="btn btn-info btn-action btn-sm" 
                    onclick="verificarCurso('${shortname}', ${grupoId})"
                    title="Verificar si el curso existe en Moodle">
                    <i class="fas fa-search"></i> Verificar Curso
                </button>
                
                <button class="btn btn-warning btn-action btn-sm" 
                    onclick="verificarDocente('${docenteEmail}')"
                    title="Verificar si el docente existe en Moodle">
                    <i class="fas fa-user-check"></i> Verificar Docente
                </button>
                
                <button class="btn btn-success btn-action btn-sm" 
                    onclick="crearCurso(${grupoId})"
                    ${grupoId === 0 ? 'disabled' : ''}
                    title="${grupo.moodle_course_id ? 'Este curso ya está sincronizado' : 'Crear curso, docente y matricular alumnos'}">
                    <i class="fas fa-rocket"></i> ${grupo.moodle_course_id ? 'Ya Sincronizado' : 'Crear Curso Completo'}
                </button>
            </div>

            <div id="status-${grupoId}" class="mt-3"></div>
        </div>
    `;
}

/**
 * Mostrar mensaje de error
 */
function mostrarError(mensaje) {
    $('#info-cuatrimestre').text('❌ Error');
    $('#materias-list').html(`
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i>
            <strong>Error:</strong> ${mensaje}
        </div>
    `);
    $('#materias-container').show();
}

/**
 * Mostrar mensaje de advertencia
 */
function mostrarAdvertencia(mensaje) {
    $('#info-cuatrimestre').text('⚠️ Advertencia');
    $('#materias-list').html(`
        <div class="alert alert-warning">
            <i class="fas fa-exclamation-triangle"></i>
            ${mensaje}
        </div>
    `);
    $('#materias-container').show();
}

/**
 * Verificar si curso existe en Moodle
 */
function verificarCurso(shortname, grupoId) {
    console.log(`🔍 Verificando curso: ${shortname}`);
    
    const statusDiv = $(`#status-${grupoId}`);
    statusDiv.html('<div class="spinner-border spinner-border-sm"></div> Verificando curso...');
    
    $.ajax({
        url: '../api/verificar_curso.php',
        method: 'POST',
        dataType: 'json',
        data: { shortname: shortname },
        timeout: 10000,
        success: function(data) {
            console.log("📥 Resultado verificación curso:", data);
            
            // Validar respuesta
            if (!data) {
                statusDiv.html(`<div class="alert alert-danger alert-sm">❌ Sin respuesta del servidor</div>`);
                return;
            }
            
            // Si hay error en API de Moodle
            if (data.error || !data.success) {
                statusDiv.html(`
                    <div class="alert alert-danger alert-sm">
                        <i class="fas fa-exclamation-circle"></i> 
                        <strong>Error:</strong> ${data.error || data.message || 'Error desconocido'}
                    </div>
                `);
                console.error("Error de API:", data);
                return;
            }
            
            // Mostrar resultado
            if (data.existe) {
                const courseId = data.course_id || data.course?.id || 'desconocido';
                const metodo = data.metodo ? ` (encontrado por ${data.metodo})` : '';
                statusDiv.html(`
                    <div class="alert alert-success alert-sm">
                        <i class="fas fa-check-circle"></i> 
                        Curso <strong>SÍ existe</strong> en Moodle (ID: ${courseId})${metodo}
                    </div>
                `);
            } else {
                statusDiv.html(`
                    <div class="alert alert-warning alert-sm">
                        <i class="fas fa-exclamation-triangle"></i> 
                        Curso <strong>NO existe</strong> en Moodle. Será creado automáticamente.
                    </div>
                `);
            }
        },
        error: function(xhr, status, error) {
            console.error("❌ Error en AJAX:", { status, error, response: xhr.responseText });
            statusDiv.html(`
                <div class="alert alert-danger alert-sm">
                    <i class="fas fa-exclamation-circle"></i> 
                    <strong>Error de conexión:</strong> ${error || 'No se pudo conectar'}
                    <small class="d-block mt-1">${status}</small>
                </div>
            `);
        }
    });
}

/**
 * Verificar docente en Moodle
 */
function verificarDocente(email) {
    console.log(`🔍 Verificando docente: ${email}`);
    
    const username = email.split('@')[0];
    
    $.ajax({
        url: '../api/verificar_docente.php',
        method: 'POST',
        dataType: 'json',
        data: { username: username },
        timeout: 10000,
        success: function(data) {
            console.log("📥 Resultado verificación docente:", data);
            
            // Validar respuesta
            if (!data) {
                alert('❌ Sin respuesta del servidor');
                return;
            }
            
            // Si hay error en API de Moodle
            if (data.error || !data.success) {
                alert(`❌ Error: ${data.error || data.message || 'Error desconocido'}`);
                console.error("Error de API:", data);
                return;
            }
            
            // Mostrar resultado basado en si existe o no
            let mensaje = '';
            if (data.existe) {
                const userId = data.user_id || data.usuario?.id || 'desconocido';
                const metodo = data.metodo ? ` (encontrado por ${data.metodo})` : '';
                mensaje = `✅ El docente "${username}" SÍ existe en Moodle (ID: ${userId})${metodo}`;
            } else {
                mensaje = `⚠️ El docente "${username}" NO existe en Moodle. Será creado automáticamente.`;
            }
            
            alert(mensaje);
        },
        error: function(xhr, status, error) {
            console.error("❌ Error en AJAX:", { status, error, response: xhr.responseText });
            alert(`❌ Error de conexión: ${error || status}\n\nRevisa la consola del navegador para más detalles`);
        }
    });
}

/**
 * ⚡ CREAR CURSO COMPLETO CON CONCURRENCIA - MEJORADO
 */
function crearCurso(grupoId) {
    console.log(`🚀 Iniciando creación de curso para grupo ID: ${grupoId}`);
    
    if (!grupoId || grupoId === 0) {
        alert('❌ Error: Grupo inválido');
        return;
    }
    
    if (!confirm('¿Deseas sincronizar este curso con Moodle?\n\n' +
        '✅ Verificará si el curso existe (si no, lo crea)\n' +
        '✅ Verificará si el docente existe (si no, lo crea)\n' +
        '✅ Procesará alumnos EN PARALELO\n' +
        '✅ Matriculará a todos en el curso\n\n' +
        'Esto puede tardar unos minutos.')) {
        return;
    }
    
    mostrarModalProgreso();
    
    $.ajax({
        url: '../api/procesar_grupo_concurrente.php',
        method: 'POST',
        dataType: 'json',
        data: { grupo_id: grupoId },
        timeout: 120000, // 2 minutos timeout

        success: function(data) {
            console.log('📦 RESPUESTA DEL PROCESO:', data);
            cerrarModalProgreso();
            
            if (data.success) {
                mostrarResultados(data);
            } else {
                alert('❌ Error: ' + (data.error || 'Error desconocido'));
                if (data.debug) {
                    console.log('🔍 Debug:', data.debug);
                }
            }
        },
        error: function(xhr, status, error) {
            cerrarModalProgreso();
            console.error('❌ Error en la petición:', {
                status: status,
                error: error,
                response: xhr.responseText
            });
            alert('Error al procesar el grupo. Ver consola para detalles.');
        }
    });
}

/**
 * Mostrar modal de progreso
 */
function mostrarModalProgreso() {
    const modal = `
        <div class="modal fade" id="progressModal" data-bs-backdrop="static" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-body text-center p-5">
                        <div class="spinner-border text-primary mb-3" style="width: 3rem; height: 3rem;"></div>
                        <h5>⚡ Procesando con Concurrencia Real</h5>
                        <p class="text-muted">Creando curso, docente y procesando alumnos en paralelo...</p>
                        <div class="progress mt-3">
                            <div class="progress-bar progress-bar-striped progress-bar-animated" 
                                 style="width: 100%"></div>
                        </div>
                        <small class="text-muted mt-2 d-block">
                            Usando cURL Multi para peticiones concurrentes
                        </small>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    $('body').append(modal);
    $('#progressModal').modal('show');
}

/**
 * Cerrar modal de progreso
 */
function cerrarModalProgreso() {
    $('#progressModal').modal('hide');
    setTimeout(() => $('#progressModal').remove(), 500);
}

/**
 * Mostrar resultados del proceso
 */
function mostrarResultados(data) {
    const totalAlumnos = data.total_alumnos || 0;
    const alumnosProcesados = data.alumnos_procesados || 0;
    const alumnosCreados = data.alumnos_creados || 0;
    const alumnosMatriculados = data.alumnos_matriculados || 0;
    const alumnosYaExistian = data.alumnos_ya_existian || 0;
    const tiempoEjecucion = data.tiempo_ejecucion || 0;
    
    let html = `
        <div class="modal fade" id="resultsModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header bg-success text-white">
                        <h5 class="modal-title">
                            <i class="fas fa-check-circle"></i> ✅ Sincronización Completada
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <h6>📊 Resumen de la Sincronización:</h6>
                        <ul class="list-group mb-3">
                            <li class="list-group-item">
                                <strong>🎓 Curso:</strong> ${data.curso_creado ? '✅ Recién creado' : '✅ Ya sincronizado'} 
                                (ID: ${data.curso_id || 'N/A'})
                            </li>
                            <li class="list-group-item ${data.usando_admin ? 'bg-warning' : ''}">
                                <strong>👨‍🏫 Docente:</strong> ${data.docente_creado ? '✅ Recién creado' : '✅ Ya sincronizado'} 
                                (ID: ${data.docente_id || 'N/A'})
                                ${data.usando_admin ? '<br><small class="text-danger">⚠️ Se usó admin temporalmente</small>' : ''}
                            </li>
                            <li class="list-group-item">
                                <strong>👥 Total alumnos:</strong> ${totalAlumnos}
                            </li>
                            <li class="list-group-item">
                                <strong>✅ Alumnos procesados:</strong> ${alumnosProcesados}
                            </li>
                            <li class="list-group-item">
                                <strong>🆕 Alumnos creados:</strong> ${alumnosCreados}
                            </li>
                            <li class="list-group-item">
                                <strong>♻️ Alumnos que ya existían:</strong> ${alumnosYaExistian}
                            </li>
                            <li class="list-group-item">
                                <strong>📝 Alumnos matriculados:</strong> ${alumnosMatriculados}
                            </li>
                            <li class="list-group-item bg-light">
                                <strong>⏱️ Tiempo de ejecución:</strong> 
                                <span class="badge bg-primary">${tiempoEjecucion} segundos</span>
                            </li>
                        </ul>
                        
                        ${data.advertencia ? `
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle"></i>
                                <strong>Advertencia:</strong> ${data.advertencia}
                            </div>
                        ` : ''}
                        
                        ${data.errores && data.errores.length > 0 ? `
                            <div class="alert alert-warning">
                                <strong>⚠️ Advertencias/Errores:</strong>
                                <ul class="mb-0 mt-2 small">
                                    ${data.errores.slice(0, 5).map(err => `<li>${err}</li>`).join('')}
                                    ${data.errores.length > 5 ? `<li><em>...y ${data.errores.length - 5} más</em></li>` : ''}
                                </ul>
                            </div>
                        ` : ''}
                        
                        <div class="alert alert-info">
                            <i class="fas fa-link"></i>
                            <strong>Enlace al curso en Moodle:</strong><br>
                            <a href="${data.curso_url}" target="_blank" class="text-break">${data.curso_url}</a>
                        </div>
                        
                        ${data.debug && data.debug.length > 0 ? `
                            <details class="mt-3">
                                <summary style="cursor: pointer; color: #666;">
                                    <strong>🔍 Ver log de depuración (${data.debug.length} eventos)</strong>
                                </summary>
                                <pre style="background: #f5f5f5; padding: 10px; margin-top: 10px; max-height: 300px; overflow-y: auto; font-size: 11px;">${data.debug.join('\n')}</pre>
                            </details>
                        ` : ''}
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                        <a href="${data.curso_url}" target="_blank" class="btn btn-primary">
                            <i class="fas fa-external-link-alt"></i> Ver en Moodle
                        </a>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    $('body').append(html);
    $('#resultsModal').modal('show');
    $('#resultsModal').on('hidden.bs.modal', function() {
        $(this).remove();
    });
}