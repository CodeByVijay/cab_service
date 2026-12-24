-- E3.4 Part A. Apply manually once after E3.3. Existing financial snapshots and amounts remain unchanged.
ALTER TABLE customers
 ADD company_legal_name VARCHAR(180) DEFAULT NULL,
 ADD gstin VARCHAR(15) DEFAULT NULL,
 ADD pan VARCHAR(10) DEFAULT NULL,
 ADD registered_address VARCHAR(400) DEFAULT NULL,
 ADD billing_address VARCHAR(400) DEFAULT NULL,
 ADD contact_person VARCHAR(120) DEFAULT NULL,
 ADD accounts_email VARCHAR(254) DEFAULT NULL,
 ADD corporate_code VARCHAR(40) DEFAULT NULL,
 ADD payment_terms_days SMALLINT UNSIGNED NOT NULL DEFAULT 30,
 ADD billing_period VARCHAR(12) NOT NULL DEFAULT 'monthly',
 ADD credit_limit DECIMAL(12,2) NOT NULL DEFAULT 0,
 ADD credit_status VARCHAR(12) NOT NULL DEFAULT 'disabled',
 ADD UNIQUE KEY uq_customer_corporate_code(corporate_code),
 ADD CHECK(credit_limit>=0),
 ADD CHECK(credit_status IN ('disabled','enabled','suspended'));
ALTER TABLE bookings
 ADD corporate_snapshot JSON DEFAULT NULL,
 ADD corporate_details JSON DEFAULT NULL,
 ADD payment_arrangement VARCHAR(12) NOT NULL DEFAULT 'immediate',
 ADD corporate_advance DECIMAL(12,2) NOT NULL DEFAULT 0,
 ADD credit_exception JSON DEFAULT NULL;
ALTER TABLE invoices
 ADD corporate_customer_id BIGINT UNSIGNED DEFAULT NULL,
 ADD due_date DATE DEFAULT NULL,
 ADD period_start DATE DEFAULT NULL,
 ADD period_end DATE DEFAULT NULL,
 ADD KEY ix_invoice_corporate_due(corporate_customer_id,due_date),
 ADD FOREIGN KEY(corporate_customer_id) REFERENCES customers(id);
ALTER TABLE payments
 ADD corporate_customer_id BIGINT UNSIGNED DEFAULT NULL,
 ADD KEY ix_payment_corporate(corporate_customer_id,status),
 ADD FOREIGN KEY(corporate_customer_id) REFERENCES customers(id);
CREATE TABLE corporate_contacts (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 customer_id BIGINT UNSIGNED NOT NULL,
 name VARCHAR(120) NOT NULL,
 employee_id VARCHAR(80) DEFAULT NULL,
 department VARCHAR(120) DEFAULT NULL,
 mobile VARCHAR(16) DEFAULT NULL,
 email VARCHAR(254) DEFAULT NULL,
 status VARCHAR(12) NOT NULL DEFAULT 'active',
 PRIMARY KEY(id), KEY ix_corporate_contact(customer_id,status),
 FOREIGN KEY(customer_id) REFERENCES customers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE corporate_invoice_trips (
 invoice_id BIGINT UNSIGNED NOT NULL,
 booking_id BIGINT UNSIGNED NOT NULL,
 active_slot TINYINT UNSIGNED DEFAULT 1,
 PRIMARY KEY(invoice_id,booking_id),
 UNIQUE KEY uq_corporate_billed_trip(booking_id,active_slot),
 FOREIGN KEY(invoice_id) REFERENCES invoices(id),
 FOREIGN KEY(booking_id) REFERENCES bookings(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE corporate_payment_allocations (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 payment_id BIGINT UNSIGNED NOT NULL,
 invoice_id BIGINT UNSIGNED NOT NULL,
 booking_id BIGINT UNSIGNED NOT NULL,
 amount DECIMAL(12,2) NOT NULL,
 allocated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 allocated_by BIGINT UNSIGNED NOT NULL,
 reversed_at DATETIME DEFAULT NULL,
 reversed_by BIGINT UNSIGNED DEFAULT NULL,
 reversal_reason VARCHAR(400) DEFAULT NULL,
 PRIMARY KEY(id), KEY ix_corporate_allocation_payment(payment_id,reversed_at),
 KEY ix_corporate_allocation_invoice(invoice_id,booking_id),
 FOREIGN KEY(payment_id) REFERENCES payments(id),
 FOREIGN KEY(invoice_id) REFERENCES invoices(id),
 FOREIGN KEY(booking_id) REFERENCES bookings(id),
 FOREIGN KEY(allocated_by) REFERENCES admin_users(id),
 FOREIGN KEY(reversed_by) REFERENCES admin_users(id),
 CHECK(amount>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- Preserve historical corporate invoices, including their existing immutable snapshots.
UPDATE invoices i JOIN bookings b ON b.id=i.booking_id JOIN customers c ON c.id=b.customer_id
 SET i.corporate_customer_id=c.id,i.due_date=DATE(i.issued_at)
 WHERE c.customer_type='corporate';
INSERT INTO corporate_invoice_trips(invoice_id,booking_id,active_slot)
 SELECT id,booking_id,active_slot FROM invoices WHERE corporate_customer_id IS NOT NULL;
INSERT INTO permissions(code,description) VALUES
 ('crm.corporate-accounts.view','View corporate accounts'),
 ('crm.corporate-accounts.edit','Manage corporate accounts and contacts'),
 ('payments.corporate-billing.view','View corporate billing'),
 ('payments.corporate-billing.issue','Issue corporate invoices'),
 ('payments.corporate-billing.credit','Configure corporate credit'),
 ('payments.corporate-billing.exception','Approve corporate credit exceptions'),
 ('payments.corporate-billing.allocate','Allocate verified corporate payments'),
 ('payments.corporate-billing.reverse','Reverse corporate payment allocations'),
 ('payments.corporate-statements.view','View and download corporate statements');
INSERT INTO role_permissions(role_id,permission_id)
 SELECT r.id,p.id FROM roles r CROSS JOIN permissions p
 WHERE r.code='owner' AND (p.code LIKE 'crm.corporate-accounts.%' OR p.code LIKE 'payments.corporate-billing.%' OR p.code='payments.corporate-statements.view');
