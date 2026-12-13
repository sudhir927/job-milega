<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSeekerProfilesTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'user_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
                'null'     => false,
            ],
            'gender' => [
                'type'       => 'ENUM',
                'constraint' => ['male', 'female', 'other'],
                'null'       => true,
            ],
            'dob' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'city_id' => [
                'type'     => 'INT',
                'unsigned' => true,
                'null'     => true,
            ],
            'education' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'experience_years' => [
                'type'       => 'DECIMAL',
                'constraint' => '4,1',
                'default'    => '0.0',
            ],
            'expected_salary' => [
                'type' => 'INT',
                'null' => true,
            ],
            'skills' => [
                'type' => 'JSON',
                'null' => true,
            ],
            'languages' => [
                'type' => 'JSON',
                'null' => true,
            ],
            'resume_path' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'photo' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'about' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'profile_complete_percent' => [
                'type'       => 'TINYINT',
                'constraint' => 4,
                'default'    => 0,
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

        $this->forge->addPrimaryKey('user_id');
        $this->forge->addKey('city_id', false, false, 'idx_seeker_city_id');
        $this->forge->addKey('experience_years', false, false, 'idx_seeker_experience');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('city_id', 'cities', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('seeker_profiles', true, ($this->db->DBDriver === 'MySQLi' ? ['ENGINE' => 'InnoDB'] : []));
    }

    public function down()
    {
        $this->forge->dropTable('seeker_profiles', true);
    }
}
