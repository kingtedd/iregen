<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTenantVpnConnectionsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'auto_increment' => true,
            ],
            'tenant_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
            ],
            'name' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
            ],
            'protocol' => [
                'type' => 'ENUM',
                'constraint' => ['wireguard', 'vless', 'vmess', 'shadowsocks', 'trojan', 'socks', 'http', 'openvpn'],
                'default' => 'socks',
            ],
            'server' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
            ],
            'port' => [
                'type' => 'INT',
                'constraint' => 11,
                'null' => true,
            ],
            'config' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'status' => [
                'type' => 'ENUM',
                'constraint' => ['disconnected', 'connecting', 'connected', 'error'],
                'default' => 'disconnected',
            ],
            'last_connected_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'last_error' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'auto_connect' => [
                'type' => 'TINYINT',
                'constraint' => 1,
                'default' => 1,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'deleted_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('tenant_id');
        $this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('tenant_vpn_connections');
    }

    public function down()
    {
        $this->forge->dropTable('tenant_vpn_connections');
    }
}
