-- ==========================================================
-- IMYA SOLUTIONS — Triggers de automatización
-- ==========================================================
-- Requiere haber corrido antes tablas_imya_solutions.sql
-- (usa Cliente, Tecnico, Dispositivo, Reparacion, Presupuesto,
-- Mensaje y HistorialReparacion ya creadas).
-- ==========================================================


-- ==========================================================
-- 1) NUEVO PRESUPUESTO -> Reparacion pasa a 'presupuestado'
-- ==========================================================
-- Se dispara cada vez que el técnico carga un presupuesto
-- nuevo (INSERT en Presupuesto). No pisa el estado si la
-- reparación ya está más adelantada (aprobado, en_reparacion,
-- finalizado, entregado) para no "retroceder" el flujo por
-- error si se vuelve a insertar un presupuesto en un caso raro.

DROP TRIGGER IF EXISTS trg_presupuesto_insert_actualiza_reparacion;

DELIMITER $$

CREATE TRIGGER trg_presupuesto_insert_actualiza_reparacion
AFTER INSERT ON Presupuesto
FOR EACH ROW
BEGIN

    UPDATE Reparacion
    SET estado = 'presupuestado'
    WHERE id_reparacion = NEW.id_reparacion
    AND estado IN ('ingresado', 'en_diagnostico', 'presupuestado');

END$$

DELIMITER ;


-- ==========================================================
-- 2) PRESUPUESTO -> 'aprobado'/'pendiente'  =>  Reparacion
-- ==========================================================
-- Este es el trigger que ya mencionás en los comentarios de
-- presupuesto.php (trg_presupuesto_update_actualiza_reparacion).
-- Cubre dos casos:
--   a) el presupuesto pasa a 'aprobado'   -> Reparacion 'aprobado'
--   b) el presupuesto vuelve a 'pendiente' (el técnico edita un
--      presupuesto ya existente en vez de crear uno nuevo, o el
--      cliente rechaza y el técnico vuelve a proponer) ->
--      Reparacion 'presupuestado', sin pisar estados más
--      avanzados (aprobado, en_reparacion, etc.)

DROP TRIGGER IF EXISTS trg_presupuesto_update_actualiza_reparacion;

DELIMITER $$

CREATE TRIGGER trg_presupuesto_update_actualiza_reparacion
AFTER UPDATE ON Presupuesto
FOR EACH ROW
BEGIN

    IF NEW.estado = 'aprobado' AND OLD.estado <> 'aprobado' THEN

        UPDATE Reparacion
        SET estado = 'aprobado'
        WHERE id_reparacion = NEW.id_reparacion;

    ELSEIF NEW.estado = 'pendiente' AND OLD.estado <> 'pendiente' THEN

        UPDATE Reparacion
        SET estado = 'presupuestado'
        WHERE id_reparacion = NEW.id_reparacion
        AND estado IN ('ingresado', 'en_diagnostico', 'presupuestado');

    END IF;

END$$

DELIMITER ;


-- ==========================================================
-- 3) HISTORIAL AUTOMÁTICO DE ESTADOS DE REPARACION
-- ==========================================================
-- La tabla HistorialReparacion se crea en tablas_imya_solutions.sql

DROP TRIGGER IF EXISTS trg_reparacion_update_historial;

DELIMITER $$

CREATE TRIGGER trg_reparacion_update_historial
AFTER UPDATE ON Reparacion
FOR EACH ROW
BEGIN

    IF NEW.estado <> OLD.estado THEN

        INSERT INTO HistorialReparacion
            (id_reparacion, estado_anterior, estado_nuevo, fecha_cambio)
        VALUES
            (NEW.id_reparacion, OLD.estado, NEW.estado, NOW());

    END IF;

END$$

DELIMITER ;


-- ==========================================================
-- 4) BLOQUEAR BORRADO DE MENSAJES DE NEGOCIACIÓN
-- ==========================================================
-- Este trigger YA EXISTÍA en la base antes de armar los otros
-- tres — lo agrego acá solo para tener el script completo en
-- un solo archivo. Reconstruido a partir de SHOW TRIGGERS (el
-- evento, la tabla y el inicio del IF); verificá que coincida
-- exacto con el tuyo corriendo:
--
--     SHOW CREATE TRIGGER trg_mensaje_bloquear_borrado_negociacion;
--
-- y comparando el "SQL Original Statement" completo con esto.
-- Si difiere, avisame y lo corrijo.

DROP TRIGGER IF EXISTS trg_mensaje_bloquear_borrado_negociacion;

DELIMITER $$

CREATE TRIGGER trg_mensaje_bloquear_borrado_negociacion
BEFORE DELETE ON Mensaje
FOR EACH ROW
BEGIN

    IF OLD.contenido LIKE '[NEGOCIACION%' THEN

        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'No se puede borrar un mensaje de negociación.';

    END IF;

END$$

DELIMITER ;
