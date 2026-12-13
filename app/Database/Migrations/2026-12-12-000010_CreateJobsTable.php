<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateJobsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'company_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
                'null'     => false,
            ],
            'employer_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
                'null'     => false,
            ],
            'category_id' => [
                'type'     => 'INT',
                'unsigned' => true,
                'null'     => false,
            ],
            'city_id' => [
                'type'     => 'INT',
                'unsigned' => true,
                'null'     => false,
            ],
            'title' => [
                'type'       => 'VARCHAR',
                'constraint' => 180,
                'null'       => false,
            ],
            'slug' => [
                'type'       => 'VARCHAR',
                'constraint' => 220,
                'null'       => false,
            ],
            'description' => [
                'type' => 'TEXT',
                'null' => false,
            ],
            'salary_min' => [
                'type' => 'INT',
                'null' => true,
            ],
            'salary_max' => [
                'type' => 'INT',
                'null' => true,
            ],
            'salary_type' => [
                'type'       => 'ENUM',
                'constraint' => ['monthly', 'daily'],
                'default'    => 'monthly',
            ],
            'job_type' => [
                'type'       => 'ENUM',
                'constraint' => ['full_time', 'part_time', 'wfh', 'shift'],
                'default'    => 'full_time',
            ],
            'experience_min' => [
                'type'       => 'DECIMAL',
                'constraint' => '4,1',
                'default'    => '0.0',
            ],
            'education_req' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'gender_pref' => [
                'type'       => 'ENUM',
                'constraint' => ['any', 'male', 'female'],
                'default'    => 'any',
            ],
            'openings' => [
                'type'    => 'INT',
                'default' => 1,
            ],
            'locality' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
            ],
            'skills' => [
                'type' => 'JSON',
                'null' => true,
            ],
            'contact_phone' => [
                'type'       => 'VARCHAR',
                'constraint' => 15,
                'null'       => true,
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['pending', 'active', 'paused', 'closed', 'rejected'],
                'default'    => 'pending',
            ],
            'reject_reason' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'is_featured' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
            ],
            'expires_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'views_count' => [
                'type'    => 'INT',
                'default' => 0,
            ],
            'applies_count' => [
                'type'    => 'INT',
                'default' => 0,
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
        $this->forge->addKey('slug', false, false, 'idx_jobs_slug');
        $this->forge->addKey(['status', 'city_id', 'category_id', 'created_at'], false, false, 'idx_search');
        $this->forge->addForeignKey('company_id', 'companies', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('employer_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('category_id', 'categories', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('city_id', 'cities', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('jobs', true, ($this->db->DBDriver === 'MySQLi' ? ['ENGINE' => 'InnoDB'] : []));

        if ($this->db->DBDriver === 'MySQLi') {
            $table = $this->db->prefixTable('jobs');
            $this->db->query("ALTER TABLE `{$table}` ADD FULLTEXT KEY `ft_title_desc` (`title`, `description`)");
        }
    }

    public function down()
    {
        $this->forge->dropTable('jobs', true);
    }
}
