<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdateAuthForEmailOtp extends Migration
{
    public function up()
    {
        // Only alter users/otp_requests if upgrading an earlier schema without email OTP columns
        if (! $this->db->fieldExists('email', 'otp_requests')) {
            $this->forge->modifyColumn('users', [
                'phone' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 15,
                    'null'       => true,
                ],
            ]);

            $usersTable = $this->db->prefixTable('users');
            if ($this->db->DBDriver === 'MySQLi') {
                $this->db->query("ALTER TABLE `{$usersTable}` ADD UNIQUE KEY `uq_users_email` (`email`)");
            } else {
                $this->db->query("CREATE UNIQUE INDEX IF NOT EXISTS `uq_users_email` ON `{$usersTable}` (`email`)");
            }

            $this->forge->addColumn('otp_requests', [
                'email' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 150,
                    'null'       => true,
                    'after'      => 'id',
                ],
            ]);

            $this->forge->modifyColumn('otp_requests', [
                'phone' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 15,
                    'null'       => true,
                ],
            ]);

            $otpTable = $this->db->prefixTable('otp_requests');
            if ($this->db->DBDriver === 'MySQLi') {
                $this->db->query("ALTER TABLE `{$otpTable}` ADD INDEX `idx_otp_email` (`email`)");
            } else {
                $this->db->query("CREATE INDEX IF NOT EXISTS `idx_otp_email` ON `{$otpTable}` (`email`)");
            }
        }

        // Create refresh_tokens table for JWT refresh & logout revocation
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'user_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
                'null'     => false,
            ],
            'token_hash' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'null'       => false,
            ],
            'expires_at' => [
                'type' => 'DATETIME',
                'null' => false,
            ],
            'revoked_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'ip_address' => [
                'type'       => 'VARCHAR',
                'constraint' => 45,
                'null'       => true,
            ],
            'user_agent' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('token_hash', 'uq_refresh_token_hash');
        $this->forge->addKey('user_id', false, false, 'idx_refresh_user_id');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('refresh_tokens', true, ($this->db->DBDriver === 'MySQLi' ? ['ENGINE' => 'InnoDB'] : []));
    }

    public function down()
    {
        $this->forge->dropTable('refresh_tokens', true);
    }
}
