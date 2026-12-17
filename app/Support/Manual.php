<?php

namespace App\Support;

/**
 * Manual de usuario dentro del sistema. Cada tema va ligado a una opción del
 * menú (el nombre de su ruta) y solo se muestra si esa opción está en el menú
 * del usuario: así el manual respeta, sin reglas propias, los permisos del
 * cargo y los módulos del plan (App\Support\Navigation). El administrador ve
 * todo; un cajero, solo lo que puede usar.
 *
 * Cada tema: título, para qué sirve, pasos y consejos ("Fíjate en").
 *
 * Un paso o consejo puede ser un texto (lo ve todo el que ve la pantalla) o
 * ['texto', 'can' => 'permiso'] si solo aplica a quien puede hacer esa acción;
 * 'a|b' = basta con uno de los dos. Así un cajero sin permiso de anular no lee
 * cómo anular una venta.
 */
final class Manual
{
    /** Temas de la sección Plataforma (solo el superadmin). */
    public const PLATFORM = ['companies.index', 'plans.index', 'subscriptions.index', 'users.index', 'roles.index', 'login-locks.index', 'system-updates.index', 'data-generator.index', 'global-settings.edit'];

    /** @var array<string, array{title: string, summary: string, steps: array<int, string|array{0: string, can: string}>, tips?: array<int, string|array{0: string, can: string}>}> */
    public const TOPICS = [
        // ── Inicio ────────────────────────────────────────────────────────
        'dashboard' => [
            'title' => 'El Inicio',
            'summary' => 'Lo primero que ves al entrar: lo del día y lo que necesita atención.',
            'steps' => [
                'Revisa la agenda de hoy: las citas que siguen abiertas, primero las que están en atención o esperando.',
                'Mira las cifras del día y del mes que tu cargo puede ver (cobrado, por cobrar, gastos, saldos).',
                'Toca un aviso de color (laboratorio atrasado, stock bajo, lotes por vencer…) para ir directo a donde se resuelve.',
                'Usa los accesos rápidos para lo que haces todos los días.',
            ],
            'tips' => [
                'Lo que aparece en el Inicio depende de tu cargo: cada persona ve lo suyo.',
                'El botón ☰ de arriba oculta el menú para trabajar con la pantalla completa.',
                'La campana de arriba avisa lo que requiere atención (stock bajo, citas sin confirmar, cobros vencidos…) y lo nuevo en Dexi. El número rojo baja solo cuando lo resuelves.',
            ],
        ],

        // ── Pacientes ─────────────────────────────────────────────────────
        'patients.index' => [
            'title' => 'Pacientes y su ficha',
            'summary' => 'Todo lo de un paciente está en su ficha: datos, alertas médicas, odontograma, historia, planes, citas, pagos, documentos y recordatorios.',
            'steps' => [
                'Busca primero por nombre, CI, teléfono o número de historia (por ejemplo «HC-12») para no registrar dos veces al mismo paciente.',
                ['Si no aparece, toca «Registrar …»: el formulario se abre con el nombre ya escrito.', 'can' => 'patients.create'],
                ['Completa los datos y el WhatsApp. Si es menor de edad, el tutor (nombre y teléfono) es obligatorio.', 'can' => 'patients.create|patients.edit'],
                ['Llena la anamnesis: las condiciones y alergias importantes quedan como alerta roja «Antes de atender».', 'can' => 'patients.create|patients.edit'],
                ['En «Documentos y fotos», arrastra radiografías, fotos o consentimientos y elige su tipo.', 'can' => 'patient_files.create'],
            ],
            'tips' => [
                'El número de historia (HC-000001) es correlativo y no se reutiliza.',
                ['Un paciente con documentos no se borra: se desactiva.', 'can' => 'patients.delete|patients.edit'],
                'Los filtros de arriba muestran, por ejemplo, quién tiene alertas médicas o cumple años hoy.',
            ],
        ],

        // ── Agenda ────────────────────────────────────────────────────────
        'appointments.index' => [
            'title' => 'Calendario de citas',
            'summary' => 'La agenda de la clínica por día, semana o mes, con el color de cada profesional. No deja chocar citas.',
            'steps' => [
                ['Toca un espacio libre: la fecha, la hora y el profesional ya vienen puestos.', 'can' => 'appointments.create'],
                ['Busca al paciente (o regístralo con «Paciente nuevo») y elige el procedimiento: la duración se pone sola.', 'can' => 'appointments.create'],
                ['Elige una de las horas libres y guarda.', 'can' => 'appointments.create'],
                ['Para mover una cita, arrástrala a otra hora; para alargarla, estírala.', 'can' => 'appointments.edit'],
                'Toca una cita para ver su detalle y su historial.',
                ['Desde la cita puedes confirmarla, cancelarla (con motivo) o enviar el recordatorio por WhatsApp.', 'can' => 'appointments.edit'],
            ],
            'tips' => [
                ['Si la cita choca con otra o queda fuera del horario, el sistema pregunta si va como sobreturno.', 'can' => 'appointments.create|appointments.edit'],
                'El filtro por profesional se recuerda; «ver canceladas y no asistidas» muestra las que no se cumplieron.',
                'Cada cita guarda su historial: quién la creó, la movió o le cambió el estado.',
            ],
        ],
        'appointments.today' => [
            'title' => 'Hoy y sala de espera',
            'summary' => 'El tablero de recepción para el día: quién falta llegar, quién espera, a quién están atendiendo.',
            'steps' => [
                ['Cuando llega el paciente, toca «Llegó»: pasa a «En sala de espera» y empieza a contar el tiempo.', 'can' => 'appointments.edit'],
                ['El odontólogo toca «Atender»: se abre la consulta y la cita pasa a «En atención».', 'can' => 'consultations.create'],
                ['Si el paciente no viene, márcalo como «No vino».', 'can' => 'appointments.edit'],
                'Usa las flechas para ver el día anterior o el siguiente.',
            ],
            'tips' => [
                'El tiempo de espera se pone en rojo a los 20 minutos.',
                'Las citas atrasadas se marcan solas.',
            ],
        ],
        'availability.index' => [
            'title' => 'Disponibilidad de los profesionales',
            'summary' => 'Quién atiende pacientes, en qué horario y cuándo no está (vacaciones, congresos, feriados).',
            'steps' => [
                'Revisa el horario de cada profesional y los días bloqueados.',
                ['Marca a la persona como «atiende pacientes» y elige su especialidad y su color en la agenda.', 'can' => 'schedules.edit'],
                ['Arma su horario semanal por bloques (mañana y tarde) o usa una plantilla: L–V partido, corrido, sábado, copiar lunes.', 'can' => 'schedules.edit'],
                ['Agrega bloqueos para vacaciones o feriados, de un profesional o de toda la clínica.', 'can' => 'schedules.edit'],
            ],
            'tips' => ['En un bloqueo no se puede agendar; fuera del horario, solo como sobreturno.'],
        ],

        // ── Atención clínica ──────────────────────────────────────────────
        'consultations.index' => [
            'title' => 'Consultas y odontograma',
            'summary' => 'La consulta es donde trabaja el odontólogo: lo que registra marca el odontograma, avanza el plan y queda listo para cobrar.',
            'steps' => [
                ['Abre la consulta con «Atender» desde la cita, el tablero de hoy o la ficha del paciente.', 'can' => 'consultations.create'],
                'Lee las alertas médicas en rojo antes de empezar.',
                ['Escribe motivo, examen y evolución: se guarda solo mientras escribes.', 'can' => 'consultations.edit'],
                ['Agrega diagnósticos (con su CIE-10) y procedimientos realizados, por pieza y caras.', 'can' => 'consultations.edit'],
                ['En el odontograma, elige la herramienta y toca la pieza o la cara: rojo es hallazgo, azul es tratamiento hecho.', 'can' => 'odontogram.edit'],
                ['Si hace falta, escribe indicaciones y la receta con una plantilla, e imprímela.', 'can' => 'consultations.edit'],
                ['Al terminar, «Cerrar y firmar». Puedes programar el próximo control.', 'can' => 'consultations.edit'],
            ],
            'tips' => [
                'Una consulta cerrada ya no se cambia: solo admite notas de corrección con fecha y autor.',
                'En el odontograma nada se borra: quitar un registro lo deja como resuelto, con motivo.',
                'Registrar un procedimiento marca el odontograma y descuenta sus insumos del inventario.',
            ],
        ],
        'treatment-plans.index' => [
            'title' => 'Planes de tratamiento y presupuestos',
            'summary' => 'El presupuesto del paciente, armado desde su odontograma, y el avance de cada tratamiento.',
            'steps' => [
                ['Desde la ficha del paciente, crea el plan: Dexi propone los procedimientos a partir de los hallazgos rojos del odontograma.', 'can' => 'treatment_plans.create'],
                ['Ajusta ítems, fases, precios y descuento mientras esté en borrador.', 'can' => 'treatment_plans.edit'],
                'Imprime el presupuesto (A4, por fases) para el paciente.',
                ['Cuando el paciente o su tutor acepta, márcalo como aprobado: desde ahí los precios ya no cambian.', 'can' => 'treatment_plans.edit'],
                ['En cada consulta, «Hecho hoy» marca el ítem como realizado. Con todo hecho, el plan se termina solo.', 'can' => 'consultations.edit'],
            ],
            'tips' => [
                'Lo que se agrega a un plan aprobado entra como «adicional»; lo que se quita queda como cancelado.',
                'Los filtros muestran los planes por aprobar, en curso, terminados o rechazados.',
            ],
        ],
        'lab-orders.index' => [
            'title' => 'Laboratorio',
            'summary' => 'Órdenes de trabajo para coronas, puentes, carillas, prótesis o férulas, y su seguimiento hasta instalarlas.',
            'steps' => [
                ['Crea la orden: paciente, pieza(s), material, color VITA, indicaciones, laboratorio y fecha de entrega.', 'can' => 'lab_orders.create'],
                'Imprime la hoja para el laboratorio.',
                ['Cambia el estado según avanza: enviado → en proceso → recibido → instalado.', 'can' => 'lab_orders.edit'],
                ['Si llega mal, «Devolver para ajuste».', 'can' => 'lab_orders.edit'],
            ],
            'tips' => [
                'Los atrasados, los que llegan hoy y los que faltan instalar se ven en la lista y en el Inicio.',
                ['El costo del laboratorio se paga desde Finanzas, agrupando varias órdenes en un solo pago.', 'can' => 'lab_orders.edit'],
            ],
        ],

        // ── Ventas y caja ─────────────────────────────────────────────────
        'sales.create' => [
            'title' => 'Cobrar',
            'summary' => 'El cobro al paciente: lo que se le hizo en sus consultas, lo pendiente de su plan y productos.',
            'steps' => [
                'Revisa que tu caja esté abierta: sin caja abierta no se puede cobrar.',
                'Elige al paciente: aparece lo pendiente de cobro (lo realizado y los ítems de sus planes aprobados).',
                'Marca lo que se cobra; puedes sumar productos o un concepto libre y aplicar descuentos.',
                'Elige el método de pago; puedes combinar varios. QR, tarjeta y transferencia piden el número de comprobante.',
                'Si no paga todo, lo que falta queda como saldo con fecha de pago.',
                'Imprime el recibo o envíalo por WhatsApp.',
            ],
            'tips' => [
                'El vuelto se calcula solo sobre el efectivo.',
                'Lo realizado se cobra una sola vez: el sistema no deja cobrar dos veces lo mismo.',
            ],
        ],
        'sales.index' => [
            'title' => 'Ventas',
            'summary' => 'Todas las ventas, con lo cobrado por método de pago y lo que queda por cobrar.',
            'steps' => [
                'Usa los filtros: hoy, este mes, con saldo o anuladas, o busca por paciente.',
                'Abre una venta para ver su detalle o reimprimir el recibo.',
                ['Si quedó saldo, registra ahí mismo el abono.', 'can' => 'receivables.create'],
                ['Si hubo un error, anula la venta con un motivo y hazla de nuevo.', 'can' => 'sales.delete'],
            ],
            'tips' => [
                ['Una venta no se edita: se anula. Lo cobrado sale de la caja y lo atendido vuelve a pendiente.', 'can' => 'sales.delete'],
            ],
        ],
        'receivables.index' => [
            'title' => 'Cuentas por cobrar',
            'summary' => 'Quién le debe a la clínica, cuánto y desde cuándo.',
            'steps' => [
                'Revisa la lista: las deudas vencidas aparecen marcadas.',
                'Toca el WhatsApp para enviar el recordatorio de pago con el texto ya escrito.',
                ['Cuando el paciente paga, registra el abono a su cuenta.', 'can' => 'receivables.create'],
            ],
            'tips' => [['Un abono a la cuenta paga primero la deuda más antigua.', 'can' => 'receivables.create']],
        ],
        'cash.index' => [
            'title' => 'Caja',
            'summary' => 'El turno de caja: apertura, movimientos, arqueo y cierre.',
            'steps' => [
                ['Al empezar el día, elige tu caja y ábrela con el efectivo inicial.', 'can' => 'cash.open'],
                'Durante el día, todos los cobros y abonos entran a ese turno.',
                ['Registra ingresos, egresos o retiros que no sean ventas (por ejemplo, un retiro para el banco).', 'can' => 'cash.movements'],
                ['Al cerrar, cuenta el efectivo e ingrésalo: el sistema muestra si sobra o falta.', 'can' => 'cash.close'],
            ],
            'tips' => [
                'Solo el efectivo cuenta en el arqueo; QR, tarjeta y transferencia no.',
                'Los gastos pagados desde la caja se descuentan del efectivo esperado.',
                'Los cierres anteriores quedan en el historial.',
            ],
        ],

        // ── Finanzas ──────────────────────────────────────────────────────
        'finance-accounts.index' => [
            'title' => 'Cuentas',
            'summary' => 'Dónde está el dinero de la clínica: banco, caja chica, billeteras.',
            'steps' => [
                ['Crea cada cuenta con su tipo y su saldo inicial.', 'can' => 'accounts.create'],
                'Abre una cuenta para ver su extracto, con el saldo después de cada movimiento.',
                ['Registra un ingreso o egreso manual, o transfiere entre cuentas.', 'can' => 'account_movements.create'],
            ],
            'tips' => [
                'El saldo nunca se edita a mano: solo cambia con movimientos. Anular deja el movimiento contrario a la vista.',
                ['Una cuenta solo se elimina con saldo cero.', 'can' => 'accounts.delete'],
            ],
        ],
        'expenses.index' => [
            'title' => 'Gastos',
            'summary' => 'En qué se gasta: gastos generales, pagos a proveedores, al personal y servicios básicos.',
            'steps' => [
                'Elige la pestaña: Generales, Proveedores, Personal o Servicios básicos.',
                ['Toca «Registrar gasto», pon el monto y la categoría (en Proveedores y Personal se elige sola).', 'can' => 'expenses.create'],
                ['En «¿De dónde sale el dinero?», elige una cuenta o una caja abierta.', 'can' => 'expenses.create'],
                ['Adjunta la foto o el PDF del comprobante.', 'can' => 'expenses.create'],
                'En Servicios básicos, mira qué falta pagar este mes.',
                ['Para pagar un servicio, usa «Registrar»: el último importe ya viene puesto.', 'can' => 'expenses.create'],
            ],
            'tips' => [
                ['Un gasto no se edita: se anula, y el dinero vuelve a donde salió.', 'can' => 'expenses.delete'],
                ['No se registran gastos con fecha futura.', 'can' => 'expenses.create'],
            ],
        ],
        'expense-categories.index' => [
            'title' => 'Categorías de gasto',
            'summary' => 'Cómo se agrupan los gastos para los reportes.',
            'steps' => [
                'Revisa las categorías por tipo (general, proveedor, personal, servicio básico).',
                ['Crea una nueva si hace falta; en servicios básicos, indica si es mensual o anual.', 'can' => 'expense_categories.create'],
            ],
            'tips' => ['Una categoría con gastos no se borra: se desactiva.'],
        ],

        // ── Inventario ────────────────────────────────────────────────────
        'products.index' => [
            'title' => 'Productos e insumos',
            'summary' => 'Lo que usa y vende la clínica: cuánto hay en cada consultorio y qué está por vencer.',
            'steps' => [
                'Busca un producto para ver su stock por consultorio y sus lotes.',
                ['Crea el producto con su unidad, costo, precio de venta y stock mínimo.', 'can' => 'products.create'],
                ['Si se controla por lote, registra el lote y el vencimiento al dar la entrada.', 'can' => 'inventory.create'],
                ['Desde un producto, registra entradas, salidas o un ajuste por conteo.', 'can' => 'inventory.create'],
                ['Con los productos bajo el mínimo, usa «Nueva compra con estos».', 'can' => 'purchases.create'],
            ],
            'tips' => [
                'Las salidas usan primero el lote que vence antes, nunca uno vencido.',
                'Los insumos de cada procedimiento se descuentan solos al registrarlo en la consulta.',
                'Bajo el mínimo y lotes que vencen en 60 días aparecen también en el Inicio.',
            ],
        ],
        'stock-movements.index' => [
            'title' => 'Movimientos (kardex)',
            'summary' => 'El historial de cada entrada, salida, ajuste y traslado, con el saldo después de cada uno.',
            'steps' => [
                'Filtra por producto, tipo de movimiento o fecha.',
                ['Registra un traslado para pasar stock de un consultorio a otro.', 'can' => 'inventory.create'],
            ],
            'tips' => [['Ningún movimiento se borra: un error se corrige con un ajuste.', 'can' => 'inventory.create']],
        ],

        // ── Compras ───────────────────────────────────────────────────────
        'purchases.index' => [
            'title' => 'Compras',
            'summary' => 'Reponer insumos comprando a proveedores, al contado o a crédito.',
            'steps' => [
                'Revisa las compras y abre una para ver su detalle, lo recibido y lo pagado.',
                ['Crea la compra: proveedor, productos, cantidades y costo.', 'can' => 'purchases.create'],
                ['Marca si ya llegó o si es un pedido.', 'can' => 'purchases.create'],
                ['Cuando llega, «Recibir»: se puede recibir por partes, con lote y vencimiento.', 'can' => 'purchases.edit'],
                ['Si se paga al contado, elige de dónde sale el dinero.', 'can' => 'purchases.create|purchases.edit'],
            ],
            'tips' => [
                'El stock entra al costo real de la compra.',
                ['Una compra se anula solo si no tiene recepciones ni pagos.', 'can' => 'purchases.delete'],
            ],
        ],
        'purchases.payables' => [
            'title' => 'Cuentas por pagar',
            'summary' => 'Lo que la clínica debe a proveedores por compras a crédito.',
            'steps' => [
                'Revisa a quién se le debe y desde cuándo.',
                ['Registra un pago o una cuota, eligiendo la cuenta o la caja de donde sale.', 'can' => 'purchases.edit'],
            ],
            'tips' => [['Anular un pago devuelve el dinero a donde salió.', 'can' => 'purchases.delete']],
        ],
        'suppliers.index' => [
            'title' => 'Proveedores',
            'summary' => 'Depósitos dentales, laboratorios y demás a quienes la clínica les compra o paga.',
            'steps' => [
                'Busca el proveedor por su nombre.',
                ['Si no está, créalo con sus datos de contacto.', 'can' => 'suppliers.create'],
                'Abre su ficha para ver lo que se le ha pagado.',
            ],
            'tips' => [['También puedes crear un proveedor al vuelo mientras registras un pago.', 'can' => 'suppliers.create']],
        ],

        // ── Equipo ────────────────────────────────────────────────────────
        'personal.index' => [
            'title' => 'Odontólogos y personal',
            'summary' => 'Las personas que trabajan en la clínica y su acceso al sistema.',
            'steps' => [
                'Busca a la persona para ver su ficha y su cargo.',
                ['Crea la ficha de la persona y elige su cargo: el cargo define qué puede hacer en el sistema.', 'can' => 'personal.create'],
                ['Si va a usar Dexi, activa «Acceso al sistema» con su correo y una contraseña.', 'can' => 'personal.create|personal.edit'],
                ['Si alguien olvida su contraseña, edita su ficha y ponle una nueva.', 'can' => 'personal.edit'],
                ['Para quitarle el acceso, desactívala.', 'can' => 'personal.edit'],
            ],
            'tips' => [
                ['Cada acceso ocupa un lugar del cupo de usuarios del plan.', 'can' => 'personal.create|personal.edit'],
                ['Tras 5 intentos fallidos el acceso se bloquea un rato y la persona aparece como «Bloqueado»: tócale «Desbloquear» o ponle una contraseña nueva.', 'can' => 'personal.edit'],
            ],
        ],
        'commissions.index' => [
            'title' => 'Comisiones y producción',
            'summary' => 'Lo que gana cada odontólogo. Las comisiones se generan solas al cobrar y se pagan liquidando.',
            'steps' => [
                ['En «Reglas», define la comisión por profesional, procedimiento o especialidad, en porcentaje o monto fijo.', 'can' => 'commissions.edit'],
                'Revisa la tarjeta «Comisiones por pagar»: cuánto se le debe a cada uno.',
                ['Abre un profesional y «Liquidar»: elige de dónde sale el dinero; se crea el gasto y el comprobante con firmas.', 'can' => 'commissions.create'],
                'Mira la producción de cada uno: atendido, vendido, comisiones, pagado y pendiente.',
            ],
            'tips' => [
                'Si hay varias reglas, gana la más específica.',
                'Si se anula una venta ya liquidada, la comisión se descuenta en la próxima liquidación.',
            ],
        ],
        'commissions.mine' => [
            'title' => 'Mis comisiones',
            'summary' => 'Lo que has ganado por tus atenciones y lo que te falta cobrar.',
            'steps' => [
                'Revisa tus comisiones pendientes y de qué venta sale cada una.',
                'Mira tus liquidaciones anteriores.',
            ],
            'tips' => ['Solo ves lo tuyo. También está en la app.'],
        ],

        // ── Reportes ──────────────────────────────────────────────────────
        'reports.index' => [
            'title' => 'Reportes',
            'summary' => 'Cómo va la clínica, con cada cifra comparada con el período anterior.',
            'steps' => [
                'Elige la pestaña del tema que quieres ver.',
                'Elige el período: este mes, mes pasado, 30 o 90 días, este año o fechas a mano.',
                'Si hay varios consultorios, elige uno o mira todos.',
                'Lee la flecha junto a cada cifra: compara con el período anterior del mismo largo.',
                ['Exporta a Excel si lo necesitas.', 'can' => 'reports.export'],
            ],
            'tips' => ['Las cifras de dinero solo las ve quien tiene el permiso de reportes financieros.'],
        ],

        // ── Comunicaciones ────────────────────────────────────────────────
        'communications.index' => [
            'title' => 'Para enviar hoy',
            'summary' => 'Los WhatsApp del día con el texto ya escrito: recordatorios de citas, cumpleaños, controles, inasistencias y saldos vencidos.',
            'steps' => [
                'Revisa la lista del día.',
                ['Toca «Enviar»: se abre WhatsApp con el mensaje; puedes corregirlo antes de mandarlo.', 'can' => 'communications.create'],
                ['Si el paciente confirma su cita, toca «Confirmó».', 'can' => 'communications.create'],
                ['En los controles, marca «Hecho» o «Descartar».', 'can' => 'communications.create'],
            ],
            'tips' => [
                'Queda anotado quién lo envió y a qué hora, para no escribir dos veces.',
                'Los mensajes salen del WhatsApp de la clínica, sin costo.',
            ],
        ],
        'communications.followups' => [
            'title' => 'Seguimientos y controles',
            'summary' => 'Los controles programados a cada paciente (por ejemplo, limpieza cada 6 meses).',
            'steps' => [
                ['Programa un control desde la ficha del paciente (pestaña Recordatorios) o al cerrar una consulta.', 'can' => 'communications.create'],
                ['Elige un plazo rápido (1 semana a 1 año) o una fecha.', 'can' => 'communications.create'],
                'El día que vence, aparece en «Para enviar hoy».',
            ],
        ],
        'communications.history' => [
            'title' => 'Enviados',
            'summary' => 'El historial de mensajes enviados a los pacientes.',
            'steps' => ['Filtra por tipo de mensaje, fecha o paciente.'],
        ],
        'communications.templates' => [
            'title' => 'Mensajes',
            'summary' => 'El texto de cada tipo de mensaje.',
            'steps' => [
                ['Edita el texto usando las variables entre llaves: {nombre}, {fecha}, {hora}, {profesional}, {saldo}…', 'can' => 'communications.edit'],
                'Mira la vista previa tipo WhatsApp.',
                ['Si quieres el texto original, usa «Volver al sugerido».', 'can' => 'communications.edit'],
            ],
        ],

        // ── Configuración ─────────────────────────────────────────────────
        'settings.edit' => [
            'title' => 'Datos de la clínica',
            'summary' => 'Nombre, contacto, logo y las reglas generales de la clínica.',
            'steps' => [
                ['Completa nombre, contacto, dirección y sube el logo (sale en recetas, presupuestos y recibos).', 'can' => 'settings.edit'],
                'Revisa moneda, zona horaria y formato de fecha.',
                ['Define el horario de atención y la duración de la cita por defecto.', 'can' => 'settings.edit'],
            ],
        ],
        'procedures.index' => [
            'title' => 'Procedimientos y tarifario',
            'summary' => 'El catálogo de tratamientos con sus precios: de aquí salen los precios de consultas, presupuestos y cobros.',
            'steps' => [
                'Busca un procedimiento para ver su precio y su duración.',
                ['Si la lista está vacía, carga el catálogo sugerido de 42 procedimientos con un clic.', 'can' => 'procedures.create'],
                ['Usa el filtro «Sin precio»: escribe el precio y Enter te pasa al siguiente.', 'can' => 'procedures.edit'],
                ['En cada procedimiento indica la duración en la agenda y a qué se aplica (paciente, pieza, cara o arcada).', 'can' => 'procedures.create|procedures.edit'],
                ['Con el botón 📦, indica qué insumos consume.', 'can' => 'procedures.edit'],
                ['Para subir precios, usa el ajuste por porcentaje, con vista previa.', 'can' => 'procedures.edit'],
            ],
            'tips' => [['Un procedimiento borrado se archiva: las citas y ventas viejas lo siguen mostrando.', 'can' => 'procedures.delete']],
        ],
        'specialties.index' => [
            'title' => 'Especialidades',
            'summary' => 'Las especialidades de la clínica, con su color, para agrupar el tarifario y la agenda.',
            'steps' => [
                'Revisa las especialidades y su color.',
                ['Crea o edita la especialidad y elige su color.', 'can' => 'procedures.edit'],
            ],
            'tips' => [['Una especialidad con procedimientos solo se desactiva.', 'can' => 'procedures.edit']],
        ],
        'payment-methods.index' => [
            'title' => 'Métodos de pago',
            'summary' => 'Las formas en que los pacientes pueden pagar.',
            'steps' => [
                'Revisa qué métodos de pago usa la clínica.',
                ['Deja activos los que usa la clínica: efectivo, QR, tarjeta, transferencia.', 'can' => 'payment_methods.edit'],
            ],
            'tips' => ['Solo el efectivo cuenta en el arqueo de caja.'],
        ],

        // ── Administración ────────────────────────────────────────────────
        'branches.index' => [
            'title' => 'Consultorios',
            'summary' => 'Las sucursales de la clínica.',
            'steps' => [
                'Revisa los consultorios de la clínica con su dirección y teléfono.',
                ['Crea un consultorio por cada sucursal, con su dirección y teléfono.', 'can' => 'branches.create'],
            ],
            'tips' => ['La cantidad de consultorios depende del plan.'],
        ],
        'cajas.index' => [
            'title' => 'Cajas',
            'summary' => 'Las cajas donde se cobra, por consultorio.',
            'steps' => [
                'Revisa las cajas de cada consultorio.',
                ['Crea al menos una caja por consultorio.', 'can' => 'cajas.create'],
            ],
        ],
        'cargos.index' => [
            'title' => 'Cargos y permisos',
            'summary' => 'Qué puede hacer cada cargo en el sistema.',
            'steps' => [
                'Abre un cargo y revisa sus permisos por módulo.',
                ['Marca o desmarca lo que ese cargo puede ver, crear, editar o eliminar.', 'can' => 'cargos.edit'],
            ],
            'tips' => ['Al cambiar los permisos de un cargo cambian el menú y este manual de todas las personas con ese cargo.'],
        ],
        'subscription.show' => [
            'title' => 'Mi suscripción',
            'summary' => 'El plan de la clínica, su vencimiento y los módulos que incluye.',
            'steps' => ['Revisa el plan, la fecha de vencimiento y el uso de cupos (usuarios, personal, consultorios).'],
            'tips' => ['Si la suscripción vence, el sistema queda en solo lectura: se consulta pero no se registra.'],
        ],

        // ── Plataforma (superadmin) ───────────────────────────────────────
        'companies.index' => [
            'title' => 'Clínicas',
            'summary' => 'Las clínicas que usan Dexi.',
            'steps' => [
                'Crea una clínica con su administrador.',
                'Entra a una clínica para verla como la ven ellos; vuelve con «Volver al Modo Global».',
            ],
            'tips' => ['Los datos de cada clínica están aislados: nadie ve lo de otra.'],
        ],
        'plans.index' => [
            'title' => 'Planes',
            'summary' => 'Qué módulos y cupos trae cada plan.',
            'steps' => ['Edita un plan para cambiar sus módulos, cupos y precio.'],
            'tips' => ['Al quitar un módulo, desaparece del menú de las clínicas con ese plan.'],
        ],
        'subscriptions.index' => [
            'title' => 'Suscripciones',
            'summary' => 'El plan y el vencimiento de cada clínica.',
            'steps' => ['Revisa las suscripciones vigentes y por vencer, y renueva o cambia el plan.'],
        ],
        'users.index' => [
            'title' => 'Usuarios',
            'summary' => 'Todas las cuentas de acceso de la plataforma.',
            'steps' => ['Busca un usuario para ver a qué clínicas tiene acceso.'],
            'tips' => ['Las clínicas dan acceso a su gente desde Odontólogos y personal.'],
        ],
        'roles.index' => [
            'title' => 'Roles',
            'summary' => 'Los roles base y sus permisos, que usan los cargos de las clínicas.',
            'steps' => ['Revisa o ajusta los permisos de cada rol.'],
        ],
        'login-locks.index' => [
            'title' => 'Bloqueos de acceso',
            'summary' => 'Las cuentas y conexiones bloqueadas por intentos fallidos de inicio de sesión.',
            'steps' => [
                'Revisa «Bloqueados ahora»: si es una cuenta (un correo) o una conexión (una IP), y hasta cuándo.',
                'Si el bloqueo fue un error de alguien de la clínica, toca «Desbloquear».',
                'Mira los intentos fallidos de las últimas 24 h para detectar a alguien probando contraseñas.',
            ],
            'tips' => [
                'Tras 5 fallos se bloquea la cuenta y tras 20 desde una misma conexión, la conexión. Cada bloqueo repetido en el día dura el doble.',
                'Mientras dura el bloqueo no se entra ni con la contraseña correcta.',
            ],
        ],
        'system-updates.index' => [
            'title' => 'Novedades de Dexi',
            'summary' => 'Lo que aparece como «Novedades de Dexi» en la campana de todas las clínicas.',
            'steps' => [
                'Toca «Nueva novedad», escribe el título y el detalle, y elige un ícono.',
                'En «Para», déjalo en «Todas las clínicas» o elige un módulo: solo la verán las clínicas cuyo plan lo tiene.',
                'Deja marcado «Publicar ahora» para que salga en la campana; sin marcar queda como borrador.',
            ],
            'tips' => [
                'Cada persona la ve resaltada como nueva hasta que abre la campana.',
                'Con cada actualización del sistema también llega un script SQL (database/sql/novedades) que la registra sin duplicarla.',
            ],
        ],
        'data-generator.index' => [
            'title' => 'Generar datos',
            'summary' => 'Datos de prueba para una clínica: pacientes, citas, ventas, compras, gastos y trabajos de laboratorio.',
            'steps' => [
                'Elige la clínica y el rango de fechas.',
                'Marca qué generar (o «Marcar todo») y cuántos de cada tipo.',
                'Toca «Generar datos» y revisa el resumen: cuántos se crearon y los avisos.',
            ],
            'tips' => [
                'Cada registro queda en su fecha, lo registra una persona de la clínica al azar y el profesional que atendió también sale al azar.',
                'Las ventas abren y cierran la caja de cada día; las compras suben el stock; gastos y compras pagadas salen de la cuenta con más saldo.',
                'Solo las citas admiten fechas futuras. Los datos generados no se distinguen de los reales: úsalo en clínicas de prueba.',
            ],
        ],
        'global-settings.edit' => [
            'title' => 'Configuración global',
            'summary' => 'Los ajustes que valen para toda la plataforma.',
            'steps' => ['Revisa y guarda los ajustes generales.'],
        ],
    ];

    /** El manual de un usuario: su menú, y en cada tema solo los pasos que su cargo puede hacer. */
    public static function forUser(\App\Models\User $user, ?\App\Models\Company $company): array
    {
        return self::for(Navigation::for($user, $company), fn (string $permission) => $user->hasPermissionInCompany($permission, $company));
    }

    /**
     * Las secciones del menú del usuario con los temas del manual que le tocan.
     * $can decide los pasos y consejos marcados con un permiso (null = todos).
     *
     * @param  array<int, array{key: string, label: string, icon: string, color: string, items: array}>  $menu
     * @param  (\Closure(string): bool)|null  $can
     */
    public static function for(array $menu, ?\Closure $can = null): array
    {
        $sections = [];
        foreach ($menu as $section) {
            $topics = [];
            foreach ($section['items'] as $item) {
                $topic = self::TOPICS[$item['route'] ?? ''] ?? null;
                if ($topic) {
                    $topic['steps'] = self::allowed($topic['steps'], $can);
                    $topic['tips'] = self::allowed($topic['tips'] ?? [], $can);
                    $topics[] = $topic + ['anchor' => self::anchor($item['route']), 'url' => $item['url'], 'menu' => $item['label']];
                }
            }
            if ($topics !== []) {
                $sections[] = ['key' => $section['key'], 'label' => $section['label'], 'icon' => $section['icon'], 'color' => $section['color'], 'topics' => $topics];
            }
        }

        return $sections;
    }

    /**
     * Los textos que el usuario puede usar: los libres siempre, los marcados
     * con 'can' solo si tiene alguno de esos permisos.
     *
     * @param  array<int, string|array{0: string, can: string}>  $lines
     * @return array<int, string>
     */
    public static function allowed(array $lines, ?\Closure $can): array
    {
        $out = [];
        foreach ($lines as $line) {
            if (is_string($line)) {
                $out[] = $line;
            } elseif ($can === null || collect(explode('|', $line['can']))->contains(fn (string $p) => $can($p))) {
                $out[] = $line[0];
            }
        }

        return $out;
    }

    /**
     * Cuántos temas tiene una clínica completa: sin los de la plataforma (solo
     * superadmin) ni «Mis comisiones» (solo para quien no administra las de todos).
     * Si alguien ve menos, se le avisa que el manual muestra solo lo de su cargo.
     */
    public static function clinicTotal(): int
    {
        return count(array_diff_key(self::TOPICS, array_flip([...self::PLATFORM, 'commissions.mine'])));
    }

    /** El ancla del tema de una ruta del menú (o null si no tiene). */
    public static function anchor(?string $route): ?string
    {
        return $route && isset(self::TOPICS[$route]) ? 'm-'.str_replace('.', '-', $route) : null;
    }
}
