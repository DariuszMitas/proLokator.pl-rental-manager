<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261223082040 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE contract (id INT AUTO_INCREMENT NOT NULL, start_date DATE DEFAULT NULL, end_date DATE DEFAULT NULL, rent_amount NUMERIC(10, 2) DEFAULT NULL, media_advance NUMERIC(10, 2) DEFAULT NULL, due_day INT NOT NULL, deposit_amount NUMERIC(10, 2) DEFAULT NULL, deposit_paid_at DATE DEFAULT NULL, status VARCHAR(16) NOT NULL, unit_id INT NOT NULL, tenant_id INT DEFAULT NULL, tenant2_id INT DEFAULT NULL, INDEX IDX_E98F2859F8BD700D (unit_id), INDEX IDX_E98F28599033212A (tenant_id), INDEX IDX_E98F28591FF2788A (tenant2_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE demo_intent (id INT AUTO_INCREMENT NOT NULL, action VARCHAR(40) NOT NULL, payload JSON NOT NULL, draft JSON NOT NULL, created_at DATETIME NOT NULL, confirmed_at DATETIME DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE document (id INT AUTO_INCREMENT NOT NULL, type VARCHAR(20) NOT NULL, title VARCHAR(255) NOT NULL, storage_path VARCHAR(255) DEFAULT NULL, issued_on DATE DEFAULT NULL, status VARCHAR(20) NOT NULL, uploaded_at DATETIME NOT NULL, original_name VARCHAR(255) DEFAULT NULL, mime_type VARCHAR(127) DEFAULT NULL, size INT DEFAULT NULL, unit_id INT DEFAULT NULL, contract_id INT DEFAULT NULL, person_id INT DEFAULT NULL, template_id INT DEFAULT NULL, INDEX IDX_D8698A76F8BD700D (unit_id), INDEX IDX_D8698A762576E0FD (contract_id), INDEX IDX_D8698A76217BBB47 (person_id), INDEX IDX_D8698A765DA0FB8 (template_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE document_template (id INT AUTO_INCREMENT NOT NULL, type VARCHAR(20) NOT NULL, name VARCHAR(190) NOT NULL, storage_path VARCHAR(255) NOT NULL, unit_id INT DEFAULT NULL, INDEX IDX_18A1EEDAF8BD700D (unit_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE note (id INT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, created_at DATETIME NOT NULL, author_id INT NOT NULL, person_id INT DEFAULT NULL, unit_id INT DEFAULT NULL, contract_id INT DEFAULT NULL, document_id INT DEFAULT NULL, INDEX IDX_CFBDFA14F675F31B (author_id), INDEX IDX_CFBDFA14217BBB47 (person_id), INDEX IDX_CFBDFA14F8BD700D (unit_id), INDEX IDX_CFBDFA142576E0FD (contract_id), INDEX IDX_CFBDFA14C33F7837 (document_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE payment_month (id INT AUTO_INCREMENT NOT NULL, year INT NOT NULL, month INT NOT NULL, paid_at DATE NOT NULL, amount NUMERIC(14, 2) DEFAULT NULL, contract_id INT NOT NULL, UNIQUE INDEX uniq_contract_year_month (contract_id, year, month), INDEX IDX_D9FF26B42576E0FD (contract_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE person (id INT AUTO_INCREMENT NOT NULL, first_name VARCHAR(120) NOT NULL, last_name VARCHAR(120) NOT NULL, email VARCHAR(180) DEFAULT NULL, phone VARCHAR(40) DEFAULT NULL, address VARCHAR(255) DEFAULT NULL, id_document VARCHAR(64) DEFAULT NULL, pesel VARCHAR(11) DEFAULT NULL, archived_at DATETIME DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE unit (id INT AUTO_INCREMENT NOT NULL, code VARCHAR(8) NOT NULL, name VARCHAR(190) NOT NULL, address VARCHAR(255) DEFAULT NULL, city VARCHAR(120) DEFAULT NULL, type VARCHAR(32) NOT NULL, archived_at DATETIME DEFAULT NULL, owner_id INT NOT NULL, proxy_id INT DEFAULT NULL, INDEX IDX_DCBB0C537E3C61F9 (owner_id), INDEX IDX_DCBB0C53DB26A4E (proxy_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE user (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, enabled TINYINT NOT NULL, UNIQUE INDEX uniq_user_email (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE contract ADD CONSTRAINT FK_E98F2859F8BD700D FOREIGN KEY (unit_id) REFERENCES unit (id)');
        $this->addSql('ALTER TABLE contract ADD CONSTRAINT FK_E98F28599033212A FOREIGN KEY (tenant_id) REFERENCES person (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE contract ADD CONSTRAINT FK_E98F28591FF2788A FOREIGN KEY (tenant2_id) REFERENCES person (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE document ADD CONSTRAINT FK_D8698A76F8BD700D FOREIGN KEY (unit_id) REFERENCES unit (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE document ADD CONSTRAINT FK_D8698A762576E0FD FOREIGN KEY (contract_id) REFERENCES contract (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE document ADD CONSTRAINT FK_D8698A76217BBB47 FOREIGN KEY (person_id) REFERENCES person (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE document ADD CONSTRAINT FK_D8698A765DA0FB8 FOREIGN KEY (template_id) REFERENCES document_template (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE document_template ADD CONSTRAINT FK_18A1EEDAF8BD700D FOREIGN KEY (unit_id) REFERENCES unit (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE note ADD CONSTRAINT FK_CFBDFA14F675F31B FOREIGN KEY (author_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE note ADD CONSTRAINT FK_CFBDFA14217BBB47 FOREIGN KEY (person_id) REFERENCES person (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE note ADD CONSTRAINT FK_CFBDFA14F8BD700D FOREIGN KEY (unit_id) REFERENCES unit (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE note ADD CONSTRAINT FK_CFBDFA142576E0FD FOREIGN KEY (contract_id) REFERENCES contract (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE note ADD CONSTRAINT FK_CFBDFA14C33F7837 FOREIGN KEY (document_id) REFERENCES document (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE payment_month ADD CONSTRAINT FK_D9FF26B42576E0FD FOREIGN KEY (contract_id) REFERENCES contract (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE unit ADD CONSTRAINT FK_DCBB0C537E3C61F9 FOREIGN KEY (owner_id) REFERENCES person (id)');
        $this->addSql('ALTER TABLE unit ADD CONSTRAINT FK_DCBB0C53DB26A4E FOREIGN KEY (proxy_id) REFERENCES person (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE contract DROP FOREIGN KEY FK_E98F2859F8BD700D');
        $this->addSql('ALTER TABLE contract DROP FOREIGN KEY FK_E98F28599033212A');
        $this->addSql('ALTER TABLE contract DROP FOREIGN KEY FK_E98F28591FF2788A');
        $this->addSql('ALTER TABLE document DROP FOREIGN KEY FK_D8698A76F8BD700D');
        $this->addSql('ALTER TABLE document DROP FOREIGN KEY FK_D8698A762576E0FD');
        $this->addSql('ALTER TABLE document DROP FOREIGN KEY FK_D8698A76217BBB47');
        $this->addSql('ALTER TABLE document DROP FOREIGN KEY FK_D8698A765DA0FB8');
        $this->addSql('ALTER TABLE document_template DROP FOREIGN KEY FK_18A1EEDAF8BD700D');
        $this->addSql('ALTER TABLE note DROP FOREIGN KEY FK_CFBDFA14F675F31B');
        $this->addSql('ALTER TABLE note DROP FOREIGN KEY FK_CFBDFA14217BBB47');
        $this->addSql('ALTER TABLE note DROP FOREIGN KEY FK_CFBDFA14F8BD700D');
        $this->addSql('ALTER TABLE note DROP FOREIGN KEY FK_CFBDFA142576E0FD');
        $this->addSql('ALTER TABLE note DROP FOREIGN KEY FK_CFBDFA14C33F7837');
        $this->addSql('ALTER TABLE payment_month DROP FOREIGN KEY FK_D9FF26B42576E0FD');
        $this->addSql('ALTER TABLE unit DROP FOREIGN KEY FK_DCBB0C537E3C61F9');
        $this->addSql('ALTER TABLE unit DROP FOREIGN KEY FK_DCBB0C53DB26A4E');
        $this->addSql('DROP TABLE contract');
        $this->addSql('DROP TABLE demo_intent');
        $this->addSql('DROP TABLE document');
        $this->addSql('DROP TABLE document_template');
        $this->addSql('DROP TABLE note');
        $this->addSql('DROP TABLE payment_month');
        $this->addSql('DROP TABLE person');
        $this->addSql('DROP TABLE unit');
        $this->addSql('DROP TABLE user');
    }
}
