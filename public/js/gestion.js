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
                url: '/gestion_academica/api/get_cuatrimestres.php',
                method: 'POST',
                dataType: 'json',
                data: { programa_id: programaId },
                success: function(data) {
                    console.log("📥 Cuatrimestres recibidos:", data);
                    
                    if (data.success) {
                        let options = '<option value="">Seleccione un cuatrimestre...</option>';
                        
                        // Solo cuatrimestres impares
                        for (let i = 1; i <= data.cuatrimestres; i += 2) {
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
        url: '/gestion_academica/api/get_materias.php',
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

                <!-- Botones de Alumnos (SIEMPRE visibles) -->
                <button class="btn btn-primary btn-action btn-sm" 
                    onclick="verAlumnosMatriculados(${grupo.moodle_course_id || 0}, ${grupoId})"
                    title="Ver alumnos del curso">
                    <i class="fas fa-users"></i> Ver Alumnos
                </button>
                
                <button class="btn btn-primary btn-action btn-sm" 
                    onclick="matricularAlumnos(${grupo.moodle_course_id || 0}, ${grupoId})"
                    title="Matricular alumnos en el curso">
                    <i class="fas fa-user-plus"></i> Matricular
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
        url: '/gestion_academica/api/verificar_curso.php',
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
                const courseUrl = data.course_url || '';
                const metodo = data.metodo ? ` (encontrado por ${data.metodo})` : '';
                let urlButton = '';
                if (courseUrl) {
                    urlButton = `<br><a href="${courseUrl}" target="_blank" class="btn btn-sm btn-info mt-2">
                        <i class="fas fa-external-link-alt"></i> Ver en Moodle
                    </a>`;
                }
                statusDiv.html(`
                    <div class="alert alert-success alert-sm">
                        <i class="fas fa-check-circle"></i> 
                        Curso <strong>SÍ existe</strong> en Moodle (ID: ${courseId})${metodo}
                        ${urlButton}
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
        url: '/gestion_academica/api/verificar_docente.php',
        method: 'POST',
        dataType: 'json',
        data: { 
            username: username,
            email: email
        },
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
            
            // Crear modal con credenciales
            let statusHtml = '';
            let credentialsHtml = '';
            
            if (data.existe) {
                statusHtml = `<div class="alert alert-success" role="alert">
                    <i class="fas fa-check-circle"></i> <strong>✅ Docente ya existe en Moodle</strong> (ID: ${data.user_id})
                </div>`;
            } else {
                statusHtml = `<div class="alert alert-warning" role="alert">
                    <i class="fas fa-exclamation-circle"></i> <strong>⚠️ Docente NO existe</strong> - Se creará automáticamente al sincronizar
                </div>`;
            }
            
            credentialsHtml = `
                <div class="card border-primary">
                    <div class="card-header bg-primary text-white">
                        <i class="fas fa-user-shield"></i> Credenciales de Acceso
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label"><strong>Usuario (Username):</strong></label>
                                <div class="input-group">
                                    <input type="text" class="form-control" value="${data.username}" readonly id="docenteUsername">
                                    <button class="btn btn-outline-secondary" type="button" onclick="copiarAlPortapapeles('docenteUsername', 'Username copiado')">
                                        <i class="fas fa-copy"></i> Copiar
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label"><strong>Contraseña (Password):</strong></label>
                                <div class="input-group">
                                    <input type="password" class="form-control" value="${data.password}" readonly id="docentePassword">
                                    <button class="btn btn-outline-secondary" type="button" onclick="mostrarOcultarPassword()">
                                        <i class="fas fa-eye" id="iconoOjo"></i>
                                    </button>
                                    <button class="btn btn-outline-secondary" type="button" onclick="copiarAlPortapapeles('docentePassword', 'Contraseña copiada')">
                                        <i class="fas fa-copy"></i> Copiar
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="alert alert-info" role="alert">
                            <small><i class="fas fa-info-circle"></i> Estas son las credenciales por defecto. El docente puede cambiar su contraseña después de iniciar sesión.</small>
                        </div>
                    </div>
                </div>
            `;
            
            const modalHtml = `
                <div class="modal fade" id="credencialesDocenteModal" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header bg-dark text-white">
                                <h5 class="modal-title">
                                    <i class="fas fa-user-tie"></i> Verificación de Docente
                                </h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                ${statusHtml}
                                ${credentialsHtml}
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            // Remover modal anterior si existe
            $('#credencialesDocenteModal').remove();
            
            // Agregar modal al DOM
            $('body').append(modalHtml);
            
            // Mostrar modal
            new bootstrap.Modal(document.getElementById('credencialesDocenteModal')).show();
            
            // Limpiar modal al cerrarse
            $('#credencialesDocenteModal').on('hidden.bs.modal', function() {
                $(this).remove();
            });
        },
        error: function(xhr, status, error) {
            console.error("❌ Error en AJAX:", { status, error, response: xhr.responseText });
            alert(`❌ Error de conexión: ${error || status}\n\nRevisa la consola del navegador para más detalles`);
        }
    });
}

/**
 * Mostrar/ocultar contraseña
 */
function mostrarOcultarPassword() {
    const input = document.getElementById('docentePassword');
    const icono = document.getElementById('iconoOjo');
    
    if (input.type === 'password') {
        input.type = 'text';
        icono.classList.remove('fa-eye');
        icono.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icono.classList.remove('fa-eye-slash');
        icono.classList.add('fa-eye');
    }
}

/**
 * Copiar al portapapeles
 */
function copiarAlPortapapeles(elementId, mensaje) {
    const elemento = document.getElementById(elementId);
    const texto = elemento.value;
    
    navigator.clipboard.writeText(texto).then(() => {
        alert(mensaje + '✅');
    }).catch(err => {
        console.error('Error al copiar:', err);
        alert('❌ Error al copiar al portapapeles');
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
        '✅ Creará el curso en Moodle\n' +
        '✅ Creará el docente y lo asignará\n' +
        '⏭️  Los alumnos se matricularán después\n\n' +
        'Esto tarda unos pocos segundos.')) {
        return;
    }
    
    mostrarModalProgreso();
    
    $.ajax({
        url: '/gestion_academica/api/procesar_grupo_concurrente.php',
        method: 'POST',
        dataType: 'json',
        data: { grupo_id: grupoId },
        timeout: 60000, // 1 minuto timeout (ahora es más rápido sin alumnos)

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
                        <h5>⚡ Creando Curso</h5>
                        <p class="text-muted">Creando curso y docente en Moodle...</p>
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

/**
 * Ver alumnos matriculados en un curso
 */
function verAlumnosMatriculados(courseId, grupoId) {
    console.log(`📚 Ver alumnos - Course: ${courseId}, Grupo: ${grupoId}`);
    
    // Si el curso no existe aún (courseId = 0), mostrar alumnos locales
    if (!courseId || courseId <= 0) {
        verAlumnosLocales(grupoId);
        return;
    }
    
    // Si ya existe el curso, obtener alumnos de Moodle
    obtenerAlumnosMatriculados(courseId, grupoId);
}

/**
 * Obtener alumnos matriculados en Moodle
 */
function obtenerAlumnosMatriculados(courseId, grupoId) {
    console.log(`📚 Obteniendo alumnos matriculados del curso ${courseId}, grupo ${grupoId}`);
    
    const statusDiv = $(`#status-${grupoId}`);
    statusDiv.html('<div class="spinner-border spinner-border-sm"></div> Cargando alumnos...');
    
    $.ajax({
        url: '/gestion_academica/api/obtener_alumnos_matriculados.php',
        method: 'POST',
        dataType: 'json',
        data: { 
            course_id: courseId,
            grupo_id: grupoId
        },
        timeout: 15000,
        success: function(data) {
            console.log("📥 Alumnos matriculados:", data);
            
            if (!data.success) {
                statusDiv.html(`
                    <div class="alert alert-danger alert-sm">
                        <i class="fas fa-exclamation-circle"></i> 
                        Error: ${data.error || 'Error desconocido'}
                    </div>
                `);
                return;
            }
            
            // Crear modal con lista de alumnos
            let alumnosHtml = '';
            if (data.alumnos && data.alumnos.length > 0) {
                alumnosHtml = '<table class="table table-sm table-striped">' +
                    '<thead><tr>' +
                    '<th>Nombre</th>' +
                    '<th>Matrícula</th>' +
                    '<th>Email</th>' +
                    '<th>Username</th>' +
                    '<th style="width: 120px; text-align: center;">Estado</th>' +
                    '<th style="width: 150px; text-align: center;">Acción</th>' +
                    '</tr></thead>' +
                    '<tbody>';
                
                data.alumnos.forEach(alumno => {
                    const btnId = `btn-sync-${alumno.id}`;
                    
                    // Determinar estado de sincronización
                    let estatusBadge = '';
                    let btnSincronizar = '';
                    
                    if (alumno.moodle_user_id) {
                        // Ya sincronizado
                        estatusBadge = '<span class="badge bg-success"><i class="fas fa-check-circle"></i> Sincronizado</span>';
                        btnSincronizar = `<button class="btn btn-sm btn-secondary" disabled title="Ya está sincronizado">
                            <i class="fas fa-check"></i> Listo
                        </button>`;
                    } else {
                        // No sincronizado
                        estatusBadge = '<span class="badge bg-warning text-dark"><i class="fas fa-exclamation-circle"></i> Pendiente</span>';
                        btnSincronizar = `<button class="btn btn-sm btn-primary" id="${btnId}" data-course="${courseId}" data-alumno="${alumno.id}" data-username="${alumno.username}" data-grupo="${grupoId}">
                            <i class="fas fa-sync"></i> Sincronizar
                        </button>`;
                    }
                    
                    alumnosHtml += `
                        <tr>
                            <td><strong>${alumno.firstname} ${alumno.lastname}</strong></td>
                            <td><code>${alumno.matricula}</code></td>
                            <td><small>${alumno.email}</small></td>
                            <td><code>${alumno.username}</code></td>
                            <td style="text-align: center;">${estatusBadge}</td>
                            <td style="text-align: center;">${btnSincronizar}</td>
                        </tr>
                    `;
                });
                
                alumnosHtml += '</tbody></table>';
            } else {
                alumnosHtml = '<p class="text-muted">No hay alumnos en este grupo.</p>';
            }
            
            const modalHtml = `
                <div class="modal fade" id="alumnosModal" tabindex="-1">
                    <div class="modal-dialog modal-xl">
                        <div class="modal-content">
                            <div class="modal-header bg-info text-white">
                                <h5 class="modal-title">
                                    <i class="fas fa-users"></i> Alumnos del Curso
                                </h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <p class="mb-0">
                                            <strong>Total de alumnos:</strong> <span class="badge bg-primary">${data.total_matriculados}</span>
                                        </p>
                                    </div>
                                    <div class="col-md-6 text-end">
                                        <button class="btn btn-success btn-sm" onclick="sincronizarTodosAlumnos(${courseId}, ${grupoId})">
                                            <i class="fas fa-sync"></i> Sincronizar Todos
                                        </button>
                                    </div>
                                </div>
                                <hr>
                                ${alumnosHtml}
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            // Agregar event listeners a los botones de sincronizar
            $(document).on('click', 'button[id^="btn-sync-"]', function() {
                const courseId = $(this).data('course');
                const alumnoId = $(this).data('alumno');
                const username = $(this).data('username');
                const grupoId = $(this).data('grupo');
                
                sincronizarAlumnoIndividual(courseId, alumnoId, username, grupoId, $(this));
            });
            
            // Limpiar status y mostrar modal
            statusDiv.html('');
            $('body').append(modalHtml);
            new bootstrap.Modal(document.getElementById('alumnosModal')).show();
            $('#alumnosModal').on('hidden.bs.modal', function() {
                $(this).remove();
            });
        },
        error: function(xhr, status, error) {
            console.error("❌ Error:", error);
            console.error("Response:", xhr.responseText);
            
            let errorMsg = error;
            try {
                const response = JSON.parse(xhr.responseText);
                errorMsg = response.error || error;
            } catch(e) {}
            
            statusDiv.html(`
                <div class="alert alert-danger alert-sm">
                    <i class="fas fa-exclamation-circle"></i> 
                    <strong>Error:</strong> ${errorMsg || 'No se pudieron obtener los alumnos'}
                    ${xhr.status === 400 ? '<br><small>Verifica que el curso esté sincronizado en Moodle</small>' : ''}
                </div>
            `);
        }
    });
}

/**
 * Sincronizar un alumno individual en un curso
 * Ahora usa el nuevo API sincronizar_alumnos_paralelo.php
 */
/**
 * Sincronizar un alumno individual en un curso
 * Ahora usa el nuevo API sincronizar_alumnos_paralelo.php
 */
function sincronizarAlumnoIndividual(courseId, alumnoId, username, grupoId, btnElement) {
    console.log(`👤 Sincronizando alumno ${username} (ID: ${alumnoId}) en curso ${courseId}, grupo ${grupoId}`);
    
    if (!courseId || !alumnoId || !grupoId) {
        alert('❌ Error: Faltan parámetros (course_id, alumno_id, grupo_id)');
        return;
    }
    
    const btn = btnElement;
    if (!btn) {
        alert('❌ Error: No se pudo encontrar el botón');
        return;
    }
    
    const btnOriginalHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sincronizando...';
    
    $.ajax({
        url: '/gestion_academica/api/sincronizar_alumnos_paralelo.php',
        method: 'POST',
        dataType: 'json',
        data: { 
            course_id: courseId,
            alumno_id: alumnoId,
            grupo_id: grupoId
        },
        timeout: 15000,
        success: function(data) {
            console.log("✅ Respuesta API:", data);
            
            if (data.success) {
                // Verificar si se matriculó exitosamente
                if (data.exitosos && data.exitosos.length > 0) {
                    btn.className = 'btn btn-sm btn-success';
                    btn.innerHTML = '<i class="fas fa-check"></i> ✓ Sincronizado';
                    btn.disabled = true;
                    
                    const alumnoInfo = data.exitosos[0];
                    alert(`✅ ${alumnoInfo.alumno} sincronizado exitosamente en el curso`);
                } 
                // Si ya estaba matriculado
                else if (data.ya_matriculados && data.ya_matriculados.length > 0) {
                    btn.className = 'btn btn-sm btn-info';
                    btn.innerHTML = '<i class="fas fa-check"></i> Ya sincronizado';
                    btn.disabled = true;
                    alert(`ℹ️ ${username} ya estaba sincronizado en este curso`);
                }
                // No hay exitosos ni ya_matriculados pero success=true
                else if (data.procesados > 0) {
                    btn.className = 'btn btn-sm btn-success';
                    btn.innerHTML = '<i class="fas fa-check"></i> ✓ Sincronizado';
                    btn.disabled = true;
                    alert(`✅ ${username} sincronizado exitosamente`);
                }
                // Success pero no hay resultados
                else {
                    btn.disabled = false;
                    btn.innerHTML = btnOriginalHtml;
                    alert(`⚠️ No se procesó el alumno correctamente`);
                }
            } else {
                // Error general
                btn.disabled = false;
                btn.innerHTML = btnOriginalHtml;
                const errorMsg = data.error || 'Error desconocido';
                alert(`❌ Error: ${errorMsg}`);
                console.error('Error completo:', data);
            }
        },
        error: function(xhr, status, error) {
            console.error("❌ Error AJAX:", { status, error, response: xhr.responseText });
            btn.disabled = false;
            btn.innerHTML = btnOriginalHtml;
            
            let errorMsg = error;
            let statusMsg = '';
            
            if (xhr.status === 400) {
                statusMsg = ' (Error 400 - Bad Request)';
            } else if (xhr.status === 500) {
                statusMsg = ' (Error 500 - Server Error)';
            }
            
            try {
                const resp = JSON.parse(xhr.responseText);
                errorMsg = resp.error || error;
            } catch(e) {
                errorMsg = error || 'No se pudo conectar al servidor';
            }
            
            alert(`❌ Error al sincronizar: ${errorMsg}${statusMsg}`);
        }
    });
}

/**
 * Sincronizar TODOS los alumnos del grupo EN PARALELO (Modo mejorado)
 * Ahora usa el nuevo API sincronizar_alumnos_paralelo.php
 */
function sincronizarTodosAlumnos(courseId, grupoId) {
    console.log(`✅ Sincronizando TODOS los alumnos del grupo ${grupoId} en curso ${courseId}`);
    
    if (!confirm('¿Estás seguro? Esto sincronizará todos los alumnos del grupo EN PARALELO.\n\n⏱️ Tiempo estimado: 3-5 segundos')) {
        return;
    }
    
    // Cerrar modal de alumnos
    const alumnosModal = bootstrap.Modal.getInstance(document.getElementById('alumnosModal'));
    if (alumnosModal) alumnosModal.hide();
    
    // Mostrar modal de progreso
    const progressHtml = `
        <div class="modal fade" id="progressModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header bg-success text-white">
                        <h5 class="modal-title">
                            <i class="fas fa-spinner fa-spin"></i> Sincronizando alumnos EN PARALELO...
                        </h5>
                    </div>
                    <div class="modal-body">
                        <div class="progress mb-3" style="height: 25px;">
                            <div id="progressBar" class="progress-bar bg-success" role="progressbar" style="width: 0%">0%</div>
                        </div>
                        <div id="progressText" class="text-center text-muted">Iniciando sincronización paralela...</div>
                        <div id="resultadoMatricula" class="mt-3"></div>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    $('body').append(progressHtml);
    new bootstrap.Modal(document.getElementById('progressModal')).show();
    
    $.ajax({
        url: '/gestion_academica/api/sincronizar_alumnos_paralelo.php',
        method: 'POST',
        dataType: 'json',
        data: { 
            course_id: courseId, 
            grupo_id: grupoId,
            alumno_id: 0  // 0 = sincronizar TODOS
        },
        timeout: 300000,  // 5 minutos para procesamiento paralelo
        success: function(data) {
            console.log("✅ Resultado sincronización paralela:", data);
            
            // Manejar ambas estructuras de respuesta (detalle o directo)
            const exitosos = data.detalle?.exitosos?.length || data.exitosos?.length || 0;
            const yaMatriculados = data.detalle?.ya_matriculados?.length || data.ya_matriculados?.length || 0;
            const errores = data.detalle?.errores?.length || data.errores?.length || 0;
            const tiempo = data.tiempo_ejecucion || 0;
            
            let resultadoHtml = `
                <div class="alert alert-success">
                    <h6><i class="fas fa-check-circle"></i> ⚡ Sincronización completada en ${tiempo}s</h6>
                    <ul class="mb-0 mt-2 small">
                        <li><strong>📊 Total de alumnos:</strong> ${data.total_alumnos || 0}</li>
                        <li><strong>✅ Nuevos sincronizados:</strong> <span class="badge bg-success">${exitosos}</span></li>
                        <li><strong>ℹ️ Ya sincronizados:</strong> <span class="badge bg-info">${yaMatriculados}</span></li>
                        <li><strong>❌ Con errores:</strong> <span class="badge bg-danger">${errores}</span></li>
                    </ul>
                </div>
            `;
            
            // Obtener los detalles (puede venir en data.detalle o directo en data)
            const detalleExitosos = data.detalle?.exitosos || data.exitosos || [];
            const detalleErrores = data.detalle?.errores || data.errores || [];
            
            if (detalleExitosos.length > 0) {
                resultadoHtml += `
                    <div class="alert alert-success">
                        <strong>✅ Sincronizados exitosamente (${detalleExitosos.length}):</strong>
                        <ul class="mb-0 mt-2 small">
                            ${detalleExitosos.slice(0, 5).map(e => {
                                const nombre = e.alumno?.nombre || e.nombre || 'Sin nombre';
                                const username = e.username || e.usuario?.username || '';
                                return `<li>${nombre} ${username ? `(${username})` : ''}</li>`;
                            }).join('')}
                            ${detalleExitosos.length > 5 ? 
                                `<li><em>...y ${detalleExitosos.length - 5} más</em></li>` : ''}
                        </ul>
                    </div>
                `;
            }
            
            if (detalleErrores.length > 0) {
                resultadoHtml += `
                    <div class="alert alert-warning">
                        <strong>⚠️ Errores encontrados (${detalleErrores.length}):</strong>
                        <ul class="mb-0 mt-2 small">
                            ${detalleErrores.slice(0, 5).map(e => {
                                const alumno = e.alumno || 'Desconocido';
                                const error = e.error || 'Error desconocido';
                                return `<li><strong>${alumno}:</strong> ${error}</li>`;
                            }).join('')}
                            ${detalleErrores.length > 5 ? 
                                `<li><em>...y ${detalleErrores.length - 5} más errores</em></li>` : ''}
                        </ul>
                    </div>
                `;
            }
            
            $('#resultadoMatricula').html(resultadoHtml);
            $('#progressBar').css('width', '100%').text('100%');
            $('#progressText').text(`✅ ¡Sincronización completada en ${tiempo} segundos!`).removeClass('text-muted').addClass('text-success');
        },
        error: function(xhr, status, error) {
            console.error("❌ Error:", error);
            
            let errorMsg = 'Error desconocido';
            try {
                const resp = JSON.parse(xhr.responseText);
                errorMsg = resp.error || errorMsg;
            } catch(e) {}
            
            $('#resultadoMatricula').html(`
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> 
                    <strong>Error:</strong> ${errorMsg}
                </div>
            `);
            $('#progressBar').css('width', '100%').addClass('bg-danger').text('Error');
            $('#progressText').text('❌ Error en la sincronización').removeClass('text-muted').addClass('text-danger');
        }
    });
}

/**
 * Matricular alumnos (nueva función que valida el curso)
 */
function matricularAlumnos(courseId, grupoId) {
    console.log(`🎓 Matricular alumnos - Course: ${courseId}, Grupo: ${grupoId}`);
    
    // Si el curso no existe aún, mostrar opciones
    if (!courseId || courseId <= 0) {
        const opcion = confirm(
            '❌ El curso aún no está sincronizado en Moodle.\n\n' +
            '¿Desitas:\n' +
            '✅ [OK] Crear el curso ahora\n' +
            '❌ [CANCELAR] Volver sin hacer nada\n'
        );
        
        if (opcion) {
            // Crear curso primero
            crearCurso(grupoId);
        }
        return;
    }
    
    // Si ya existe el curso, mostrar modal para seleccionar alumnos a matricular
    mostrarSelectorAlumnosParaMatricular(courseId, grupoId);
}

/**
 * Mostrar modal para seleccionar alumnos a matricular individualmente
 */
function mostrarSelectorAlumnosParaMatricular(courseId, grupoId) {
    console.log(`📋 Mostrando selector de alumnos para matricular - Curso: ${courseId}, Grupo: ${grupoId}`);
    
    // Obtener TODOS los alumnos del programa (no solo del grupo)
    $.ajax({
        url: '/gestion_academica/api/obtener_todos_alumnos_programa.php',
        method: 'POST',
        dataType: 'json',
        data: { 
            grupo_id: grupoId
        },
        timeout: 10000,
        success: function(data) {
            console.log("📥 Datos de alumnos del programa:", data);
            
            if (!data.success || !data.alumnos || data.alumnos.length === 0) {
                alert('No hay alumnos en este programa');
                return;
            }
            
            // Configuración de paginación
            const alumnosPorPagina = 10;
            const totalAlumnos = data.alumnos.length;
            const totalPaginas = Math.ceil(totalAlumnos / alumnosPorPagina);
            let paginaActual = 1;
            
            // Función para generar tabla de una página
            function generarTablaPagina(pagina) {
                const inicio = (pagina - 1) * alumnosPorPagina;
                const fin = Math.min(pagina * alumnosPorPagina, totalAlumnos);
                const alumnosPagina = data.alumnos.slice(inicio, fin);
                
                let html = '<table class="table table-hover table-bordered">' +
                    '<thead class="table-light"><tr>' +
                    '<th style="width: 40px; text-align: center;"><input type="checkbox" class="selectPaginaAlumnos" title="Seleccionar esta página"></th>' +
                    '<th><i class="fas fa-user"></i> Nombre</th>' +
                    '<th style="width: 120px;"><i class="fas fa-id-card"></i> Matrícula</th>' +
                    '<th><i class="fas fa-envelope"></i> Email</th>' +
                    '<th style="width: 200px;"><i class="fas fa-book"></i> Programa</th>' +
                    '<th style="width: 120px; text-align: center;"><i class="fas fa-calendar"></i> Cuatrimestre</th>' +
                    '</tr></thead>' +
                    '<tbody>';
                
                alumnosPagina.forEach(alumno => {
                    const yaEnGrupo = alumno.en_grupo === true;
                    const rowClass = yaEnGrupo ? 'table-success' : '';
                    
                    html += `
                        <tr class="${rowClass}">
                            <td style="text-align: center;">
                                <input type="checkbox" class="alumnoCheckbox" value="${alumno.id}" 
                                       ${yaEnGrupo ? 'checked disabled title="Ya está en el grupo"' : 'title="Agregar al grupo"'}>
                            </td>
                            <td><strong>${alumno.nombre}</strong></td>
                            <td><code style="background: #f5f5f5; padding: 2px 6px; border-radius: 3px;">${alumno.matricula}</code></td>
                            <td><small>${alumno.email}</small></td>
                            <td><small>${alumno.programa_nombre || 'N/A'}</small></td>
                            <td style="text-align: center;"><span class="badge bg-info text-white">${alumno.cuatrimestre}</span></td>
                        </tr>
                    `;
                });
                
                html += '</tbody></table>';
                return html;
            }
            
            // Función para generar controles de paginación
            function generarPaginacion(pagina) {
                let html = '<nav aria-label="Paginación de alumnos" class="d-flex justify-content-center"><ul class="pagination pagination-sm">';
                
                // Botón anterior
                if (pagina > 1) {
                    html += `<li class="page-item"><a class="page-link" href="#" data-page="1" title="Primera página"><i class="fas fa-step-backward"></i></a></li>`;
                    html += `<li class="page-item"><a class="page-link" href="#" data-page="${pagina - 1}"><i class="fas fa-chevron-left"></i></a></li>`;
                } else {
                    html += `<li class="page-item disabled"><span class="page-link"><i class="fas fa-step-backward"></i></span></li>`;
                    html += `<li class="page-item disabled"><span class="page-link"><i class="fas fa-chevron-left"></i></span></li>`;
                }
                
                // Números de página (mostrar solo 5 páginas alrededor de la actual)
                let inicio = Math.max(1, pagina - 2);
                let fin = Math.min(totalPaginas, pagina + 2);
                
                if (inicio > 1) {
                    html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
                }
                
                for (let i = inicio; i <= fin; i++) {
                    if (i === pagina) {
                        html += `<li class="page-item active"><span class="page-link">${i}</span></li>`;
                    } else {
                        html += `<li class="page-item"><a class="page-link" href="#" data-page="${i}">${i}</a></li>`;
                    }
                }
                
                if (fin < totalPaginas) {
                    html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
                }
                
                // Botón siguiente
                if (pagina < totalPaginas) {
                    html += `<li class="page-item"><a class="page-link" href="#" data-page="${pagina + 1}"><i class="fas fa-chevron-right"></i></a></li>`;
                    html += `<li class="page-item"><a class="page-link" href="#" data-page="${totalPaginas}" title="Última página"><i class="fas fa-step-forward"></i></a></li>`;
                } else {
                    html += `<li class="page-item disabled"><span class="page-link"><i class="fas fa-chevron-right"></i></span></li>`;
                    html += `<li class="page-item disabled"><span class="page-link"><i class="fas fa-step-forward"></i></span></li>`;
                }
                
                html += '</ul></nav>';
                return html;
            }
            
            const totalEnGrupo = data.en_grupo_count || 0;
            const totalPrograma = data.alumnos.length;
            
            const modalHtml = `
                <div class="modal fade" id="selectorAlumnosModal" tabindex="-1">
                    <div class="modal-dialog modal-lg" style="max-width: 90%;">
                        <div class="modal-content">
                            <div class="modal-header bg-primary text-white">
                                <h5 class="modal-title">
                                    <i class="fas fa-user-plus"></i> Agregar Alumnos al Grupo
                                </h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body" style="max-height: 70vh; overflow-y: auto;">
                                <div class="row mb-3">
                                    <div class="col-md-4">
                                        <small class="text-muted">
                                            <strong>Grupo:</strong> ${grupoId}
                                        </small>
                                    </div>
                                    <div class="col-md-4">
                                        <small class="text-muted">
                                            <strong>En grupo:</strong> ${totalEnGrupo}
                                        </small>
                                    </div>
                                    <div class="col-md-4">
                                        <small class="text-muted">
                                            <strong>Total programa:</strong> ${totalPrograma}
                                        </small>
                                    </div>
                                </div>
                                
                                <div class="alert alert-info alert-sm" role="alert">
                                    <i class="fas fa-info-circle"></i>
                                    <strong id="alumnosEnPagina">10</strong> de <strong>${totalAlumnos}</strong> alumnos | 
                                    Página <strong id="numeroPagina">1</strong> de <strong>${totalPaginas}</strong>
                                </div>
                                
                                <p class="text-muted small">
                                    <strong>ℹ️ Instrucciones:</strong> Selecciona los alumnos que deseas agregar (aparecen resaltados los que ya están en el grupo).
                                </p>
                                
                                <div id="tablaPagina" style="overflow-x: auto;"></div>
                                
                                <div id="paginacionContenedor" class="mt-3"></div>
                            </div>
                            <div class="modal-footer border-top">
                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                                    <i class="fas fa-times"></i> Cancelar
                                </button>
                                <span id="contadorSeleccionados" class="badge bg-warning text-dark" style="padding: 8px 12px; font-size: 14px;">
                                    <i class="fas fa-check-square"></i> 0 seleccionados
                                </span>
                                <button type="button" class="btn btn-success" id="btnAgregarSeleccionados" disabled>
                                    <i class="fas fa-plus-circle"></i> Agregar Seleccionados
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            // Remover modal anterior si existe
            $('#selectorAlumnosModal').remove();
            
            // Agregar modal al DOM
            $('body').append(modalHtml);
            
            // Mostrar modal
            const modal = new bootstrap.Modal(document.getElementById('selectorAlumnosModal'));
            modal.show();
            
            // Función para actualizar la página
            function actualizarPagina(pagina) {
                paginaActual = pagina;
                $('#tablaPagina').html(generarTablaPagina(pagina));
                $('#paginacionContenedor').html(generarPaginacion(pagina));
                $('#numeroPagina').text(pagina);
                const inicio = (pagina - 1) * alumnosPorPagina;
                const fin = Math.min(pagina * alumnosPorPagina, totalAlumnos);
                $('#alumnosEnPagina').text(fin - inicio);
                
                // Re-vincular eventos
                vincularEventosPagina();
            }
            
            // Función para vincular eventos
            function vincularEventosPagina() {
                // Seleccionar todos en esta página
                $('.selectPaginaAlumnos').off('change').on('change', function() {
                    const isChecked = $(this).is(':checked');
                    $('.alumnoCheckbox:not(:disabled)').prop('checked', isChecked);
                    actualizarContador();
                });
                
                // Actualizar contador al cambiar checkboxes
                $('.alumnoCheckbox').off('change').on('change', function() {
                    actualizarContador();
                });
                
                // Navegación de páginas
                $('.page-link[data-page]').off('click').on('click', function(e) {
                    e.preventDefault();
                    const pagina = $(this).data('page');
                    actualizarPagina(pagina);
                });
            }
            
            // Función para actualizar contador
            function actualizarContador() {
                const seleccionados = $('.alumnoCheckbox:checked:not(:disabled)').length;
                $('#contadorSeleccionados').html(`<i class="fas fa-check-square"></i> ${seleccionados} seleccionados`);
                
                // Habilitar/deshabilitar botón
                if (seleccionados > 0) {
                    $('#btnAgregarSeleccionados').prop('disabled', false).removeClass('btn-secondary').addClass('btn-success');
                } else {
                    $('#btnAgregarSeleccionados').prop('disabled', true).removeClass('btn-success').addClass('btn-secondary');
                }
            }
            
            // Mostrar primera página
            actualizarPagina(1);
            
            // Evento: Agregar seleccionados
            $('#btnAgregarSeleccionados').on('click', function() {
                const alumnosSeleccionados = $('.alumnoCheckbox:checked:not(:disabled)').map(function() {
                    return $(this).val();
                }).get();
                
                if (alumnosSeleccionados.length === 0) {
                    alert('❌ Debes seleccionar al menos un alumno');
                    return;
                }
                
                console.log(`✅ Agregando ${alumnosSeleccionados.length} alumnos al grupo...`, alumnosSeleccionados);
                modal.hide();
                
                // Agregar alumnos al grupo en BD
                agregarAlumnosAlGrupo(grupoId, alumnosSeleccionados);
            });
        },
        error: function() {
            alert('❌ Error al obtener los alumnos del programa');
        }
    });
}

/**
 * Agregar alumnos seleccionados al grupo
 */
function agregarAlumnosAlGrupo(grupoId, alumnosIds) {
    console.log(`➕ Agregando ${alumnosIds.length} alumnos al grupo ${grupoId}...`);
    
    $.ajax({
        url: '/gestion_academica/api/agregar_alumnos_grupo.php',
        method: 'POST',
        dataType: 'json',
        data: {
            grupo_id: grupoId,
            alumnos_ids: alumnosIds.join(',')
        },
        timeout: 30000,
        success: function(data) {
            console.log("✅ Respuesta:", data);
            
            if (data.success) {
                alert(`✅ Se agregaron ${data.agregados} alumnos al grupo correctamente`);
                // Recargar la página para ver los cambios
                location.reload();
            } else {
                alert(`❌ Error: ${data.error}`);
            }
        },
        error: function(xhr, status, error) {
            console.error("❌ Error AJAX:", error);
            console.error("Status:", xhr.status);
            console.error("Response:", xhr.responseText);
            
            // Intentar parsear la respuesta como JSON
            try {
                const data = JSON.parse(xhr.responseText);
                if (data.success) {
                    alert(`✅ Se agregaron ${data.agregados} alumnos al grupo correctamente`);
                    location.reload();
                } else {
                    alert(`❌ Error: ${data.error}`);
                }
            } catch(e) {
                alert('❌ Error al agregar alumnos: ' + error);
            }
        }
    });
}

/**
 * Ver alumnos locales de la BD (sin sincronizar a Moodle)
 */
/**
 * Ver alumnos locales de la BD (sin sincronizar a Moodle aún)
 * Mismo modal que obtenerAlumnosMatriculados pero con botones de sincronización
 */
function verAlumnosLocales(grupoId) {
    console.log(`👥 Viendo alumnos locales del grupo ${grupoId}`);
    
    $.ajax({
        url: '/gestion_academica/api/obtener_alumnos_matriculados.php',
        method: 'POST',
        dataType: 'json',
        data: { 
            course_id: 0,  // Sin curso - obtiene de BD local
            grupo_id: grupoId
        },
        timeout: 10000,
        success: function(data) {
            console.log("📥 Alumnos locales:", data);
            
            if (!data.success || !data.alumnos || data.alumnos.length === 0) {
                alert('No hay alumnos registrados en este grupo');
                return;
            }
            
            // Crear tabla igual que obtenerAlumnosMatriculados pero SIN botones de sincronizar
            // (porque no hay course_id en Moodle aún)
            let alumnosHtml = '<table class="table table-sm table-striped">' +
                '<thead><tr>' +
                '<th>Nombre</th>' +
                '<th>Matrícula</th>' +
                '<th>Email</th>' +
                '<th>Username</th>' +
                '</tr></thead>' +
                '<tbody>';
            
            data.alumnos.forEach(alumno => {
                alumnosHtml += `
                    <tr>
                        <td><strong>${alumno.firstname} ${alumno.lastname}</strong></td>
                        <td><code>${alumno.matricula}</code></td>
                        <td>${alumno.email}</td>
                        <td><code>${alumno.username}</code></td>
                    </tr>
                `;
            });
            
            alumnosHtml += '</tbody></table>';
            
            const modalHtml = `
                <div class="modal fade" id="alumnosLocalesModal" tabindex="-1">
                    <div class="modal-dialog modal-xl">
                        <div class="modal-content">
                            <div class="modal-header bg-info text-white">
                                <h5 class="modal-title">
                                    <i class="fas fa-users"></i> Alumnos del Grupo (Lista Local)
                                </h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="alert alert-warning">
                                    <i class="fas fa-exclamation-triangle"></i>
                                    <strong>⚠️ Nota:</strong> El curso aún no está sincronizado en Moodle.
                                    Estos son los alumnos registrados en la BD local.
                                </div>
                                <p class="mb-0">
                                    <strong>Total de alumnos:</strong> <span class="badge bg-primary">${data.alumnos.length}</span>
                                </p>
                                <hr>
                                ${alumnosHtml}
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            $('body').append(modalHtml);
            new bootstrap.Modal(document.getElementById('alumnosLocalesModal')).show();
            $('#alumnosLocalesModal').on('hidden.bs.modal', function() {
                $(this).remove();
            });
        },
        error: function(xhr, status, error) {
            console.error("❌ Error:", error);
            alert('❌ Error al obtener alumnos: ' + error);
        }
    });
}

/**
 * Matricular todos los alumnos del grupo (función legacy, mantener para compatibilidad)
 */
function matricularTodosAlumnos(courseId, grupoId) {
    // Redirigir a la nueva función
    sincronizarTodosAlumnos(courseId, grupoId);
}

/**
 * Abrir interfaz para matricular un alumno individual
 */
function abrirMatricularIndividual(courseId, grupoId) {
    console.log(`👤 Matriculando alumno individual`);
    
    // Cerrar modal anterior
    const modal = bootstrap.Modal.getInstance(document.getElementById('matricularModal'));
    if (modal) modal.hide();
    
    // Este es un placeholder - en una versión más completa se podría
    // agregar un formulario para buscar/seleccionar alumnos
    alert('Esta funcionalidad se desarrollará pronto. Por ahora, usa "Matricular TODOS" para matricular alumnos en masa.');
}