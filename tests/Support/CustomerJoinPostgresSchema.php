<?php

namespace Tests\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class CustomerJoinPostgresSchema
{
    public static function install(string $connectionName): void
    {
        $schema = (string) DB::connection($connectionName)->selectOne('SELECT current_schema() AS name')->name;
        $quotedSchema = '"'.str_replace('"', '""', $schema).'"';
        $schemaFunction = static fn (string $name): string => $quotedSchema.'.'.$name;

        Schema::connection($connectionName)->create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('database_user');
            $table->unsignedBigInteger('app_user_id')->nullable();
            $table->timestamp('changed_at');
            $table->string('operation');
            $table->string('table_name');
            $table->text('record_id')->nullable();
            $table->jsonb('old_data')->nullable();
            $table->jsonb('new_data')->nullable();
            $table->text('critical_message')->nullable();
        });

        $connection = DB::connection($connectionName);
        $connection->statement('ALTER TABLE '.$quotedSchema.'.appointments ADD CONSTRAINT appointments_status_check CHECK (status IN (\'scheduled\', \'confirmed\', \'completed\', \'cancelled\', \'no_show\'))');
        $connection->statement('ALTER TABLE '.$quotedSchema.'.appointments ADD CONSTRAINT appointments_time_check CHECK (ends_at > starts_at)');
        $connection->unprepared('CREATE FUNCTION '.$schemaFunction('barberhub_sanitize_jsonb').'(input_data jsonb) RETURNS jsonb LANGUAGE plpgsql IMMUTABLE AS $function$ DECLARE sanitized JSONB := COALESCE(input_data, \'{}\'::jsonb); sensitive_key TEXT; BEGIN IF input_data IS NULL THEN RETURN NULL; END IF; FOREACH sensitive_key IN ARRAY ARRAY[\'password\', \'remember_token\', \'token\', \'payload\', \'secret\', \'api_key\'] LOOP IF sanitized ? sensitive_key THEN sanitized := jsonb_set(sanitized, ARRAY[sensitive_key], \'"[REDACTED]"\'::jsonb, false); END IF; END LOOP; RETURN sanitized; END; $function$');
        $connection->unprepared('CREATE FUNCTION '.$schemaFunction('barberhub_current_app_user_id').'() RETURNS bigint LANGUAGE plpgsql STABLE AS $function$ DECLARE raw_app_user_id TEXT; BEGIN raw_app_user_id := current_setting(\'barberhub.app_user_id\', true); IF raw_app_user_id IS NULL OR raw_app_user_id = \'\' OR raw_app_user_id !~ \'^[0-9]+$\' THEN RETURN NULL; END IF; RETURN raw_app_user_id::BIGINT; END; $function$');
        $connection->unprepared('CREATE FUNCTION '.$schemaFunction('barberhub_audit_trigger').'() RETURNS trigger LANGUAGE plpgsql AS $function$ DECLARE old_json JSONB; new_json JSONB; record_identifier TEXT; BEGIN old_json := CASE WHEN TG_OP IN (\'UPDATE\', \'DELETE\') THEN '.$schemaFunction('barberhub_sanitize_jsonb').'(to_jsonb(OLD)) ELSE NULL END; new_json := CASE WHEN TG_OP IN (\'INSERT\', \'UPDATE\') THEN '.$schemaFunction('barberhub_sanitize_jsonb').'(to_jsonb(NEW)) ELSE NULL END; record_identifier := COALESCE(new_json ->> \'id\', old_json ->> \'id\'); INSERT INTO '.$quotedSchema.'.audit_logs (database_user, app_user_id, changed_at, operation, table_name, record_id, old_data, new_data, critical_message) VALUES (current_user, '.$schemaFunction('barberhub_current_app_user_id').'(), now(), TG_OP, TG_TABLE_NAME, record_identifier, old_json, new_json, NULL); IF TG_OP = \'DELETE\' THEN RETURN OLD; END IF; RETURN NEW; END; $function$');
        $connection->unprepared('CREATE TRIGGER customers_audit_after_write AFTER INSERT OR UPDATE OR DELETE ON '.$quotedSchema.'.customers FOR EACH ROW EXECUTE FUNCTION '.$schemaFunction('barberhub_audit_trigger').'()');
        $connection->unprepared('CREATE FUNCTION '.$schemaFunction('barberhub_validate_appointment_tenant').'() RETURNS trigger LANGUAGE plpgsql AS $function$ BEGIN IF NOT EXISTS (SELECT 1 FROM '.$quotedSchema.'.barbers AS b WHERE b.id = NEW.barber_id AND b.barbershop_id = NEW.barbershop_id) THEN RAISE EXCEPTION \'Appointment barber tenant mismatch\' USING ERRCODE = \'23514\'; END IF; IF NOT EXISTS (SELECT 1 FROM '.$quotedSchema.'.services AS s WHERE s.id = NEW.service_id AND s.barbershop_id = NEW.barbershop_id) THEN RAISE EXCEPTION \'Appointment service tenant mismatch\' USING ERRCODE = \'23514\'; END IF; IF NEW.customer_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM '.$quotedSchema.'.customers AS c WHERE c.id = NEW.customer_id AND c.barbershop_id = NEW.barbershop_id) THEN RAISE EXCEPTION \'Appointment customer tenant mismatch\' USING ERRCODE = \'23514\'; END IF; RETURN NEW; END; $function$');
        $connection->unprepared('CREATE TRIGGER appointments_tenant_before_write BEFORE INSERT OR UPDATE ON '.$quotedSchema.'.appointments FOR EACH ROW EXECUTE FUNCTION '.$schemaFunction('barberhub_validate_appointment_tenant').'()');
    }

    public static function installJoinFailureHooks(string $connectionName): void
    {
        $schema = (string) DB::connection($connectionName)->selectOne('SELECT current_schema() AS name')->name;
        $quotedSchema = '"'.str_replace('"', '""', $schema).'"';
        $connection = DB::connection($connectionName);

        $connection->unprepared('CREATE FUNCTION '.$quotedSchema.'.customer_join_collision_probe() RETURNS trigger LANGUAGE plpgsql AS $function$ BEGIN IF NEW.email = \'collision@example.test\' AND NEW.user_id IS NOT NULL THEN INSERT INTO '.$quotedSchema.'.customers (barbershop_id, user_id, name, email, created_at, updated_at) VALUES (NEW.barbershop_id, NEW.user_id, \'synthetic collision shadow\', \'collision-shadow@example.test\', now(), now()); END IF; IF NEW.email = \'unrelated-db-error@example.test\' AND NEW.user_id IS NOT NULL THEN RAISE EXCEPTION \'synthetic unrelated unique violation\' USING ERRCODE = \'23505\', CONSTRAINT = \'unrelated_customer_constraint\'; END IF; RETURN NEW; END; $function$');
        $connection->unprepared('CREATE TRIGGER customer_join_collision_probe BEFORE UPDATE OR INSERT ON '.$quotedSchema.'.customers FOR EACH ROW EXECUTE FUNCTION '.$quotedSchema.'.customer_join_collision_probe()');
        $connection->unprepared('CREATE FUNCTION '.$quotedSchema.'.customer_join_rollback_probe() RETURNS trigger LANGUAGE plpgsql AS $function$ BEGIN IF NEW.email = \'rollback@example.test\' AND NEW.user_id IS NOT NULL THEN RAISE EXCEPTION \'synthetic post-audit rollback\' USING ERRCODE = \'23514\'; END IF; RETURN NEW; END; $function$');
        $connection->unprepared('CREATE TRIGGER zz_customer_join_rollback_probe AFTER UPDATE ON '.$quotedSchema.'.customers FOR EACH ROW EXECUTE FUNCTION '.$quotedSchema.'.customer_join_rollback_probe()');
    }
}
