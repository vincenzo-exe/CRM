<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261212220506 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE app_user (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(120) NOT NULL, email VARCHAR(180) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, UNIQUE INDEX UNIQ_IDENTIFIER_EMAIL (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE interaction (id INT AUTO_INCREMENT NOT NULL, type VARCHAR(20) NOT NULL, description LONGTEXT NOT NULL, interaction_date DATETIME NOT NULL, lead_id INT NOT NULL, INDEX IDX_378DFDA755458D (lead_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE lead (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(160) NOT NULL, email VARCHAR(180) DEFAULT NULL, phone VARCHAR(40) DEFAULT NULL, company VARCHAR(160) DEFAULT NULL, source VARCHAR(32) NOT NULL, status VARCHAR(24) NOT NULL, created_at DATETIME NOT NULL, owner_id INT NOT NULL, INDEX IDX_LEAD_STATUS (status), INDEX IDX_289161CB7E3C61F9 (owner_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL, INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 (queue_name, available_at, delivered_at, id), PRIMARY KEY (id))');
        $this->addSql('ALTER TABLE interaction ADD CONSTRAINT FK_378DFDA755458D FOREIGN KEY (lead_id) REFERENCES lead (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE lead ADD CONSTRAINT FK_289161CB7E3C61F9 FOREIGN KEY (owner_id) REFERENCES app_user (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE interaction DROP FOREIGN KEY FK_378DFDA755458D');
        $this->addSql('ALTER TABLE lead DROP FOREIGN KEY FK_289161CB7E3C61F9');
        $this->addSql('DROP TABLE app_user');
        $this->addSql('DROP TABLE interaction');
        $this->addSql('DROP TABLE lead');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
