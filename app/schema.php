<?php
/**
 * MHUTU — Skema Database & Seeding
 * ═══════════════════════════════════════════════════════════════
 * PORTING PENUH dari blueprint Next.js/Prisma (81 model data) ke
 * MySQL (produksi cPanel) + SQLite (demo lokal), PHP murni.
 *
 * Semua tabel dibuat idempoten (CREATE TABLE IF NOT EXISTS) — aman
 * dipanggil di setiap request. Penamaan kolom mengikuti blueprint
 * Prisma (camelCase) agar 1:1 dengan docs/ARSITEKTUR.md.
 */

declare(strict_types=1);

/* ═══════════════════════════════════════════════════════════════
   DEFINISI 86 TABEL (81 model blueprint + settings + migrations
   + contact_messages + mail_log (v3.5.0))

   Format kolom: "NamaTipe" →
     ID  = primary key autoincrement
     I   = integer        IN  = integer nullable
     B   = bool (0/1)     BN  = bool nullable
     R   = real           RN  = real nullable
     S   = varchar(191)   SN  = varchar(191) nullable
     T   = text           TN  = text nullable

   Direktif: "@uniq=a,b" unique gabungan, "@idx=a,b" index. ═══ */

function mhutu_tables(): array
{
    return [
        // ═══ INTI SaaS & KEAMANAN ═══
        'tenants' => ['id ID', 'publicId S UNI', 'name S', 'slug S', 'status S', 'timezone S', 'defaultCurrency S', 'createdAt S', 'updatedAt S'],
        'users' => ['id ID', 'publicId S UNI', 'name S', 'email S UNI', 'role S', 'tenantId I', 'passwordHash SN', 'passwordSalt SN', 'passwordAlgo S', 'passwordUpdatedAt SN', 'mustChangePassword B', 'mfaSecretEncrypted SN', 'mfaEnabled B', 'mfaConfirmedAt SN', 'mfaLastStepUsed IN', 'mfaLastCodeUsed SN', 'createdAt S', 'updatedAt S'],
        'user_sessions' => ['id ID', 'publicId S UNI', 'tenantId I', 'userId I', 'tokenHash S UNI', 'tokenPrefix S', 'createdAt S', 'lastSeenAt SN', 'expiresAt S', 'revokedAt SN', 'revokedReason SN', 'userAgent SN', 'loginVia S'],
        'mfa_backup_codes' => ['id ID', 'tenantId I', 'userId I', 'codeHash S', 'usedAt SN', 'createdAt S'],
        'password_histories' => ['id ID', 'tenantId I', 'userId I', 'passwordHash S', 'passwordSalt SN', 'passwordAlgo S', 'changedAt S', 'changedBy SN'],
        'subscription_plans' => ['id ID', 'code S UNI', 'name S', 'monthlyPriceAmount I', 'maxUsers I', 'maxBookingsPerMonth I', 'maxStorageMb I', 'isActive B', 'note TN', 'createdAt S'],
        'tenant_subscriptions' => ['id ID', 'publicId S UNI', 'tenantId I', 'planCode S', 'status S', 'startedAt S', 'periodEndAt SN', 'endedAt SN', 'note SN', 'changedByName SN', 'changedByRole SN', 'createdAt S'],

        // ═══ CRM & JAMAAH ═══
        'leads' => ['id ID', 'publicId S UNI', 'tenantId I', 'name S', 'phone SN', 'email SN', 'source S', 'status S', 'assignedUserId IN', 'convertedPilgrimId IN', 'referredByAgentId IN', 'referredByName SN', 'nextFollowUpAt SN', 'notes TN', 'createdAt S', 'updatedAt S', '@idx=tenantId,status'],
        'crm_activities' => ['id ID', 'tenantId I', 'leadId IN', 'pilgrimId IN', 'userId IN', 'kind S', 'subject S', 'note TN', 'occurredAt S', 'createdAt S'],
        'pilgrims' => ['id ID', 'publicId S UNI', 'tenantId I', 'fullName S', 'preferredName SN', 'gender SN', 'birthDate SN', 'phone SN', 'email SN', 'passportMasked SN', 'passportExpiry SN', 'emergencyContact SN', 'recordStatus S', 'createdAt S', 'updatedAt S', '@idx=tenantId,recordStatus'],
        'document_items' => ['id ID', 'pilgrimId I', 'docType S', 'status S', 'verifiedAt SN', 'expiryDate SN', 'notes TN', 'updatedAt S'],
        'consents' => ['id ID', 'pilgrimId I', 'purposeCode S', 'policyVersion S', 'status S', 'capturedAt S', 'channel S'],
        'vault_files' => ['id ID', 'publicId S UNI', 'tenantId I', 'pilgrimId IN', 'docType S', 'title S', 'fileName S', 'mimeType S', 'sizeBytes I', 'sha256 S', 'storageKey SN', 'status S', 'scanNote SN', 'uploadedBy SN', 'uploadedById IN', 'createdAt S'],

        // ═══ AGEN & KOMISI ═══
        'agents' => ['id ID', 'publicId S UNI', 'tenantId I', 'code S', 'displayName S', 'phone SN', 'commissionMode S', 'commissionRateBps I', 'commissionFixedAmount I', 'annualTargetAmount I', 'taxBps I', 'status S', 'npwp SN', 'createdAt S', 'updatedAt S', '@idx=tenantId,status'],
        'commission_tiers' => ['id ID', 'tenantId I', 'agentId IN', 'name S', 'minBasisAmount I', 'rateBps I', 'active B'],
        'commissions' => ['id ID', 'publicId S UNI', 'tenantId I', 'agentId I', 'bookingId I', 'receiptId IN', 'number S', 'basisAmount I', 'rateBps I', 'amount I', 'status S', 'tierName SN', 'accrualAt S', 'paidAt SN', 'payoutRef SN', 'journalRef SN', 'createdAt S', 'updatedAt S', '@idx=tenantId,status'],
        'commission_structures' => ['id ID', 'publicId S UNI', 'tenantId I', 'agentId I', 'uplineAgentId I', 'level I', 'bps I', 'active B', 'note SN', 'createdAt S'],
        'commission_change_requests' => ['id ID', 'publicId S UNI', 'tenantId I', 'downlineAgentId I', 'uplineAgentId IN', 'action S', 'currentBps I', 'proposedBps I', 'currentLevel I', 'proposedLevel I', 'reason T', 'status S', 'requestedBy SN', 'approvedByL1 SN', 'approvedAtL1 SN', 'approvedBy SN', 'approvedAt SN', 'createdAt S', 'updatedAt S'],

        // ═══ PAKET & KEBERANGKATAN ═══
        'packages' => ['id ID', 'publicId S UNI', 'tenantId I', 'code S', 'slug S UNI', 'name S', 'name_en SN', 'name_ar SN', 'type S', 'description TN', 'description_en TN', 'description_ar TN', 'durationDays I', 'baseCurrency S', 'publishedPriceAmount I', 'hotelMakkah SN', 'hotelMadinah SN', 'airline SN', 'status S', 'createdAt S', 'updatedAt S', '@idx=tenantId,status'],
        'departures' => ['id ID', 'publicId S UNI', 'tenantId I', 'packageId I', 'code S', 'departureDate S', 'returnDate SN', 'capacity I', 'reserved I', 'status S', 'salesCutoffAt SN', 'createdAt S', 'updatedAt S', '@idx=tenantId,status'],
        'readiness_checks' => ['id ID', 'departureId I', 'checkCode S', 'label S', 'status S', 'isHardBlocker B', 'ownerRole SN', 'notes TN', 'updatedAt S'],
        'room_assignments' => ['id ID', 'publicId S UNI', 'tenantId I', 'departureId I', 'bookingPilgrimId I', 'roomNo S', 'roomType S', 'hotelName SN', 'assignedByName S', 'assignedRole SN', 'createdAt S', 'updatedAt S'],
        'bus_assignments' => ['id ID', 'publicId S UNI', 'tenantId I', 'departureId I', 'bookingPilgrimId I', 'busNo S', 'seatNo I', 'plateNo SN', 'driverName SN', 'capacity IN', 'assignedByName S', 'assignedRole SN', 'createdAt S', 'updatedAt S'],
        'manifest_versions' => ['id ID', 'departureId I', 'version I', 'status S', 'pilgrimCount I', 'payloadJson TN', 'conflictsJson TN', 'checksum S', 'generatedBy S', 'generatedRole SN', 'generatedAt S'],
        'bag_tags' => ['id ID', 'tenantId I', 'departureId I', 'pilgrimId I', 'code S', 'qrPayload S', 'status S', 'createdAt S'],
        'bag_scans' => ['id ID', 'tagId I', 'kind S', 'actorName S', 'note SN', 'scannedAt S'],
        'kit_requirements' => ['id ID', 'departureId I', 'itemId I', 'qtyPerPilgrim I'],
        'survey_responses' => ['id ID', 'tenantId I', 'departureId IN', 'bookingId IN', 'respondentName SN', 'rating I', 'feedback TN', 'createdAt S'],

        // ═══ BOOKING, TAGIHAN & PELUNASAN ═══
        'bookings' => ['id ID', 'publicId S UNI', 'tenantId I', 'code S', 'departureId I', 'agentId IN', 'leadId IN', 'status S', 'currency S', 'grossAmount I', 'discountAmount I', 'netAmount I', 'createdByUserId IN', 'confirmedAt SN', 'createdAt S', 'updatedAt S', '@uniq=tenantId,code', '@idx=tenantId,status'],
        'booking_pilgrims' => ['id ID', 'bookingId I', 'pilgrimId I', 'passengerType S', 'priceAmount I', 'status S'],
        'invoices' => ['id ID', 'publicId S UNI', 'tenantId I', 'bookingId I', 'number S', 'status S', 'currency S', 'subtotalAmount I', 'taxAmount I', 'discountAmount I', 'totalAmount I', 'dueAt SN', 'issuedAt SN', 'createdAt S', 'updatedAt S', '@uniq=tenantId,number', '@idx=tenantId,status'],
        'invoice_lines' => ['id ID', 'invoiceId I', 'lineNo I', 'description S', 'quantity I', 'unitPriceAmount I', 'lineTotalAmount I'],
        'receipts' => ['id ID', 'publicId S UNI', 'tenantId I', 'bookingId I', 'invoiceId IN', 'number S', 'channel S', 'providerRef SN', 'amount I', 'currency S', 'receivedAt S', 'verificationStatus S', 'verifiedAt SN', 'note TN', '@uniq=tenantId,number', '@idx=tenantId,verificationStatus'],
        'allocations' => ['id ID', 'receiptId I', 'invoiceId I', 'amount I', 'allocatedAt S'],
        'refunds' => ['id ID', 'publicId S UNI', 'tenantId I', 'bookingId I', 'receiptId I', 'number S', 'kind S', 'amount I', 'installmentNo I', 'installmentTotal I', 'reason T', 'channel S', 'providerRef SN', 'status S', 'requestedBy SN', 'approvedBy1 SN', 'approvedAt1 SN', 'approvedBy2 SN', 'approvedAt2 SN', 'processedAt SN', 'journalRef SN', 'createdAt S', 'updatedAt S'],

        // ═══ KEUANGAN DOUBLE-ENTRY & MULTIBELANJA ═══
        'journal_entries' => ['id ID', 'publicId S UNI', 'tenantId I', 'number S', 'entryDate S', 'memo T', 'source S', 'refType SN', 'refId SN', 'status S', 'createdAt S', '@uniq=tenantId,number'],
        'journal_lines' => ['id ID', 'entryId I', 'accountCode S', 'accountName S', 'debit I', 'credit I', '@idx=entryId'],
        'accounts' => ['id ID', 'tenantId I', 'code S', 'name S', 'category S', 'normalBalance S', 'active B'],
        'fx_rates' => ['id ID', 'tenantId I', 'currency S', 'rateToIdr I', 'asOf S', 'source SN', 'createdAt S'],
        'revaluation_runs' => ['id ID', 'publicId S UNI', 'tenantId I', 'label S', 'asOf S', 'status S', 'gainLossAmount I', 'journalRef SN', 'createdByName SN', 'createdAt S'],
        'fee_schedules' => ['id ID', 'tenantId I', 'channel S', 'feeBps I', 'fixedFeeAmount I', 'settlementDays I', 'active B'],
        'anomaly_flags' => ['id ID', 'tenantId I', 'kind S', 'severity S', 'refType SN', 'refId SN', 'detail TN', 'status S', 'resolvedBy SN', 'resolvedAt SN', 'createdAt S'],

        // ═══ SUPPLIER, PO & GUDANG (3-WAY MATCH) ═══
        'suppliers' => ['id ID', 'publicId S UNI', 'tenantId I', 'code S', 'displayName S', 'category S', 'contactName SN', 'phone SN', 'country S', 'contractNote TN', 'status S', 'createdAt S'],
        'supplier_orders' => ['id ID', 'publicId S UNI', 'tenantId I', 'supplierId I', 'departureId IN', 'number S', 'serviceDesc T', 'currency S', 'amount I', 'rateToIdr I', 'status S', 'promisedAt SN', 'fulfilledAt SN', 'evidenceNote TN', 'createdAt S', 'updatedAt S', '@uniq=tenantId,number'],
        'supplier_order_lines' => ['id ID', 'orderId I', 'description S', 'qty I', 'unitPriceAmount I', 'inventoryItemId IN'],
        'goods_receipts' => ['id ID', 'publicId S UNI', 'tenantId I', 'supplierOrderId I', 'number S', 'receivedAt S', 'status S', 'note SN', 'createdByName SN', 'createdAt S', '@uniq=tenantId,number'],
        'goods_receipt_lines' => ['id ID', 'goodsReceiptId I', 'orderLineId IN', 'description SN', 'qty I', 'inventoryItemId IN'],
        'supplier_invoices' => ['id ID', 'publicId S UNI', 'tenantId I', 'supplierId I', 'supplierOrderId IN', 'number S', 'invoiceDate S', 'dueDate SN', 'currency S', 'amount I', 'paidAmount I', 'status S', 'matchStatus SN', 'matchDetail TN', 'note TN', 'createdAt S', 'updatedAt S', '@uniq=tenantId,number'],
        'supplier_invoice_lines' => ['id ID', 'supplierInvoiceId I', 'description S', 'qty I', 'amount I'],
        'supplier_payments' => ['id ID', 'publicId S UNI', 'tenantId I', 'supplierInvoiceId I', 'number S', 'amount I', 'paidAt S', 'method S', 'note SN', 'createdByName SN', 'journalNumber SN', 'createdAt S'],
        'warehouses' => ['id ID', 'tenantId I', 'code S', 'name S', 'active B', 'createdAt S'],
        'inventory_items' => ['id ID', 'tenantId I', 'sku S UNI', 'name S', 'category S', 'unit S', 'qtyOnHand I', 'reorderPoint I', 'unitCostAmount I', 'status S', 'createdAt S', 'updatedAt S'],
        'stock_movements' => ['id ID', 'tenantId I', 'itemId I', 'kind S', 'qty I', 'balanceAfter I', 'warehouseId IN', 'refType SN', 'refId SN', 'note SN', 'actorName SN', 'occurredAt S'],
        'stock_opnames' => ['id ID', 'publicId S UNI', 'tenantId I', 'warehouseId IN', 'number S', 'opnameDate S', 'status S', 'note SN', 'createdByName SN', 'createdAt S'],
        'stock_opname_lines' => ['id ID', 'opnameId I', 'itemId I', 'systemQty I', 'countedQty I', 'diffQty I', 'note SN'],
        'fixed_assets' => ['id ID', 'publicId S UNI', 'tenantId I', 'code S', 'name S', 'category SN', 'acquisitionDate SN', 'acquisitionAmount I', 'usefulLifeMonths I', 'residualAmount I', 'status S', 'note SN', 'createdAt S', 'updatedAt S'],
        'depreciation_runs' => ['id ID', 'publicId S UNI', 'tenantId I', 'period S', 'status S', 'totalAmount I', 'journalRef SN', 'createdByName SN', 'createdAt S'],

        // ═══ HRIS & PAYROLL ═══
        'employees' => ['id ID', 'publicId S UNI', 'tenantId I', 'employeeNo S', 'fullName S', 'position S', 'department S', 'employmentType S', 'joinDate SN', 'baseSalaryAmount I', 'pph21TerBps I', 'bankAccountMasked SN', 'npwpMasked SN', 'status S', 'note TN', 'createdAt S', 'updatedAt S'],
        'attendance_records' => ['id ID', 'tenantId I', 'employeeId I', 'workDate S', 'checkIn SN', 'checkOut SN', 'status S', 'note SN', 'createdAt S'],
        'leave_requests' => ['id ID', 'tenantId I', 'employeeId I', 'kind S', 'startDate SN', 'endDate SN', 'days I', 'status S', 'approvedBy SN', 'note TN', 'createdAt S'],
        'job_candidates' => ['id ID', 'tenantId I', 'name S', 'position S', 'email SN', 'phone SN', 'stage S', 'rating I', 'note TN', 'createdAt S', 'updatedAt S'],
        'payroll_runs' => ['id ID', 'publicId S UNI', 'tenantId I', 'period S', 'status S', 'employeeCount I', 'grossTotal I', 'deductionTotal I', 'pphTotal I', 'netTotal I', 'journalNumber SN', 'createdByName SN', 'createdAt S', 'updatedAt S'],
        'payroll_items' => ['id ID', 'runId I', 'employeeId I', 'baseAmount I', 'allowanceAmount I', 'deductionAmount I', 'pph21Amount I', 'netAmount I'],

        // ═══ KEPATUHAN, KEAMANAN INFORMASI & OPSI ═══
        'licenses' => ['id ID', 'tenantId I', 'orgName S', 'licenseType S', 'licenseNumber S', 'issuedBy S', 'issuedAt SN', 'expiresAt S', 'status S', 'evidenceNote TN'],
        'compliance_items' => ['id ID', 'tenantId I', 'title S', 'category S', 'dueDate SN', 'status S', 'ownerRole SN', 'updatedAt S'],
        'policy_items' => ['id ID', 'publicId S UNI', 'tenantId I', 'code S', 'title S', 'jurisdiction S', 'issuer S', 'sourceUrl SN', 'sourceVerifiedAt SN', 'category S', 'version S', 'effectiveFrom S', 'effectiveUntil SN', 'nextReviewAt SN', 'ownerRole SN', 'status S', 'impactSummary TN', 'createdAt S', 'updatedAt S'],
        'audit_events' => ['id ID', 'tenantId I', 'actorName S', 'actorRole S', 'actionCode S', 'subjectType S', 'subjectId SN', 'summary S', 'correlationId S', 'occurredAt S', 'meta TN', 'prevHash SN', 'hash SN', 'entryNo IN', '@idx=tenantId,entryNo'],
        'audit_archives' => ['id ID', 'tenantId I', 'label S', 'firstEntryNo I', 'lastEntryNo I', 'eventCount I', 'lastHash S', 'payloadSha256 S', 'createdBy SN', 'createdAt S'],
        'case_files' => ['id ID', 'publicId S UNI', 'tenantId I', 'number S', 'caseType S', 'title S', 'priority S', 'refType SN', 'refPublicId SN', 'status S', 'ownerRole SN', 'openedAt S', 'closedAt SN', 'resolution TN', 'createdAt S', 'updatedAt S', '@uniq=tenantId,number'],
        'case_updates' => ['id ID', 'caseId I', 'actorName S', 'actorRole S', 'note T', 'evidenceNote SN', 'createdAt S'],
        'outbox_events' => ['id ID', 'tenantId I', 'eventUuid S UNI', 'aggregateType S', 'aggregateId S', 'eventType S', 'payloadJson TN', 'status S', 'publishedAt SN', 'createdAt S'],
        'config_items' => ['id ID', 'tenantId I', 'key S', 'value TN', 'category SN', 'note SN', 'updatedAt S'],
        'onboarding_tasks' => ['id ID', 'tenantId I', 'orderNo I', 'title S', 'description TN', 'role SN', 'done B', 'doneAt SN', 'doneBy SN'],
        'notifications' => ['id ID', 'tenantId I', 'role SN', 'userId IN', 'title S', 'body T', 'channel S', 'severity S', 'refType SN', 'refId SN', 'dedupeKey SN', 'readAt SN', 'createdAt S'],
        'broadcast_messages' => ['id ID', 'tenantId I', 'channel S', 'audience SN', 'title S', 'body T', 'status S', 'sentAt SN', 'sentCount I', 'createdAt S'],
        'sop_documents' => ['id ID', 'publicId S UNI', 'tenantId I', 'code S', 'title S', 'category S', 'version S', 'fileUrl SN', 'ownerRole SN', 'effectiveFrom SN', 'status S', 'createdAt S', 'updatedAt S'],
        'action_drafts' => ['id ID', 'tenantId I', 'kind S', 'refType SN', 'refId SN', 'title S', 'payloadJson TN', 'status S', 'createdBy SN', 'createdAt S', 'updatedAt S'],
        'portal_otps' => ['id ID', 'tenantId I', 'phone S', 'bookingCode S', 'codeHash S', 'channel S', 'expiresAt S', 'attempts I', 'consumedAt SN', 'requestIp SN', 'createdAt S', '@idx=phone,bookingCode'],
        'retention_runs' => ['id ID', 'publicId S UNI', 'tenantId I', 'kind S', 'cutoffDate SN', 'archivedCount I', 'status S', 'payloadSha256 SN', 'createdBy SN', 'createdAt S'],
        'annual_plans' => ['id ID', 'publicId S UNI', 'tenantId I', 'year I', 'title S', 'status S', 'createdByName SN', 'createdAt S', 'updatedAt S'],
        'annual_plan_targets' => ['id ID', 'planId I', 'lens S', 'metric S', 'targetAmount I', 'targetCount I', 'period S'],
        'annual_plan_lenses' => ['id ID', 'planId I', 'name S', 'weightPct I', 'note SN'],

        // ═══ SISTEM ═══
        'settings' => ['id ID', 'key S UNI', 'value TN'],
        'migrations' => ['id ID', 'mid S UNI', 'note SN', 'doneAt S'],
        'contact_messages' => ['id ID', 'tenantId I', 'name S', 'email SN', 'phone S', 'subject SN', 'message T', 'status S', 'createdAt S'],

        // v3.5.0 — catatan tiap percobaan kirim email (app/mail.php). status: sent|spooled|off|failed
        'mail_log' => ['id ID', 'publicId S UNI', 'tenantId I', 'toEmail S', 'subject S', 'mode S', 'status S', 'error SN', 'messageId SN', 'relatedType SN', 'relatedId IN', 'spoolPath SN', 'senderName SN', 'senderRole SN', 'createdAt S', '@idx=createdAt', '@idx=toEmail'],
    ];
}

/* ═══════════════════════════════════════════════════════════════
   KOMPILER DDL DUAL-DRIVER (MySQL + SQLite) ═══ */

function ddl_column(string $line, string $driver): string
{
    $parts = preg_split('/\s+/', trim($line)) ?: [];
    $col = array_shift($parts) ?? '';
    $type = array_shift($parts) ?? 'S';

    $map = match ($type) {
        'ID' => $driver === 'mysql'
            ? [$col, 'INT UNSIGNED NOT NULL AUTO_INCREMENT']
            : [$col, 'INTEGER PRIMARY KEY AUTOINCREMENT'],
        'I', 'B'   => [$col, $driver === 'mysql' ? 'INT' : 'INTEGER'],
        'IN', 'BN' => [$col, $driver === 'mysql' ? 'INT NULL' : 'INTEGER'],
        'R', 'RN'  => [$col, $driver === 'mysql' ? 'DOUBLE NULL' : 'REAL'],
        'S'        => [$col, $driver === 'mysql' ? 'VARCHAR(191) NOT NULL' : 'TEXT'],
        'SN'       => [$col, $driver === 'mysql' ? 'VARCHAR(191) NULL' : 'TEXT'],
        'T'        => [$col, $driver === 'mysql' ? 'TEXT NOT NULL' : 'TEXT'],
        'TN'       => [$col, $driver === 'mysql' ? 'TEXT NULL' : 'TEXT'],
        default    => [$col, $driver === 'mysql' ? 'VARCHAR(191) NULL' : 'TEXT'],
    };

    if ($type === 'ID' && $driver === 'mysql') {
        return '`' . $map[0] . '` ' . $map[1] . ' PRIMARY KEY';
    }
    return '`' . $map[0] . '` ' . $map[1];
}

function install_schema(): void
{
    $driver = db_driver();
    $pdo = db();

    foreach (mhutu_tables() as $table => $spec) {
        $cols = [];
        $uniq = [];
        $idx = [];
        foreach ($spec as $line) {
            $line = trim($line);
            if (str_starts_with($line, '@uniq=')) {
                $uniq[] = explode(',', substr($line, 6));
                continue;
            }
            if (str_starts_with($line, '@idx=')) {
                $idx[] = explode(',', substr($line, 5));
                continue;
            }
            $cols[] = ddl_column($line, $driver);
            // flag UNI pada kolom = unique satu kolom (publicId, slug, email, code, key…)
            $parts = preg_split('/\s+/', $line) ?: [];
            if (in_array('UNI', $parts, true) && $parts[0] !== 'id') {
                $uniq[] = [$parts[0]];
            }
        }

        $constraints = [];
        foreach ($uniq as $u) {
            $colsUi = implode(',', array_map(static fn($c) => "`$c`", $u));
            if ($driver === 'mysql') {
                $constraints[] = 'UNIQUE KEY `uq_' . $table . '_' . implode('_', $u) . '` (' . $colsUi . ')';
            } else {
                $constraints[] = 'UNIQUE (' . $colsUi . ')';
            }
        }

        $sql = 'CREATE TABLE IF NOT EXISTS `' . $table . '` (' . implode(', ', array_merge($cols, $constraints)) . ')';
        if ($driver === 'mysql') {
            $sql .= ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        }
        $pdo->exec($sql);

        foreach ($idx as $i) {
            $iname = 'ix_' . $table . '_' . implode('_', $i);
            $colsI = implode(',', array_map(static fn($c) => "`$c`", $i));
            try {
                $pdo->exec('CREATE INDEX `' . $iname . '` ON `' . $table . '` (' . $colsI . ')');
            } catch (PDOException) {
                // index sudah ada / tidak didukung — aman diabaikan
            }
        }
    }
}

/* ═══════════════════════════════════════════════════════════════
   MIGRATE RINGAN: pastikan tabel inti ada, kolom baru menyusul ═══ */

function migrate_light(): void
{
    install_schema();
}

/* ═══════════════════════════════════════════════════════════════
   SETTINGS DEFAULT ═══ */

function seed_default_settings(): void
{
    foreach (default_settings() as $k => $v) {
        save_setting($k, (string)$v);
    }
}

/* ═══════════════════════════════════════════════════════════════
   SEED DATA (resumable — INSERT IGNORE, aman dipanggil ulang) ═══ */

function insert_ignore(string $table, array $row): bool
{
    $cols = array_keys($row);
    $ph = implode(',', array_fill(0, count($cols), '?'));
    $sql = db_driver() === 'mysql'
        ? 'INSERT IGNORE INTO `' . $table . '` (`' . implode('`,`', $cols) . '`) VALUES (' . $ph . ')'
        : 'INSERT OR IGNORE INTO `' . $table . '` (`' . implode('`,`', $cols) . '`) VALUES (' . $ph . ')';
    $st = db()->prepare($sql);
    $st->execute(array_values($row));
    return $st->rowCount() > 0;
}

function seed_data(): array
{
    $stats = ['errors' => [], 'missing' => [], 'inserted' => 0];
    $now = date('Y-m-d H:i:s');
    $y = date('Y');
    // penjaga idempoten untuk kelompok tanpa kolom unique
    $empty = static fn(string $t): bool => (int)db()->query("SELECT COUNT(*) AS c FROM `" . $t . "`")->fetch()['c'] === 0;

    try {
        // ── Tenant utama ──
        if (insert_ignore('tenants', [
            'publicId' => 'mhutu_tenant_root', 'name' => 'MHUTU — Tenant Utama',
            'slug' => 'mhutu-utama', 'status' => 'active',
            'timezone' => 'Asia/Jakarta', 'defaultCurrency' => 'IDR',
            'createdAt' => $now, 'updatedAt' => $now,
        ])) {
            $stats['inserted']++;
        }

        // ── Paket langganan SaaS ──
        $plans = [
            ['BASIC', 'Basic', 499000, 5, 100, 512],
            ['PRO', 'Pro', 1490000, 25, 1000, 2048],
            ['ENTERPRISE', 'Enterprise', 3990000, 100, 9999, 10240],
        ];
        foreach ($plans as [$code, $name, $price, $users, $bookings, $mb]) {
            if (insert_ignore('subscription_plans', [
                'code' => $code, 'name' => $name, 'monthlyPriceAmount' => $price,
                'maxUsers' => $users, 'maxBookingsPerMonth' => $bookings,
                'maxStorageMb' => $mb, 'isActive' => 1, 'note' => null, 'createdAt' => $now,
            ])) {
                $stats['inserted']++;
            }
        }
        insert_ignore('tenant_subscriptions', [
            'publicId' => 'mhutu_sub_root', 'tenantId' => 1, 'planCode' => 'ENTERPRISE',
            'status' => 'active', 'startedAt' => $now, 'periodEndAt' => date('Y-m-d H:i:s', strtotime('+1 year')),
            'endedAt' => null, 'note' => 'Langganan seed awal', 'changedByName' => 'seed', 'changedByRole' => 'SYSTEM', 'createdAt' => $now,
        ]);

        // ── Paket perjalanan (multibahasa ID/EN/AR) ──
        $packages = [
            ['UMR-9D-A', 'umroh-9-hari-comfort', 'Umrah 9 Hari Comfort', 'Umrah 9 Days Comfort', 'عمرة 9 أيام مريحة', 'umrah',
             'Langsung ke urusan ibadah: hotel 4 bintang dekat Masjidil Haram, makan 3x, tour guide bilingual, manasik sebelum berangkat.', 9, 28500000, 'Swiss Al Maqam / setara', 'Anwar Al Madinah / setara', 'Saudia / Garuda'],
            ['UMR-12D-VIP', 'umroh-12-hari-vip', 'Umrah 12 Hari VIP', 'Umrah 12 Days VIP', 'عمرة 12 يوم VIP', 'umrah_vip',
             'Hotel bintang 5 berjalan ke Haram, bus Mercedes, sihir tanpa perantara, pendamping 1:10, makanan Indonesia & Arab.', 12, 42500000, 'Swissotel Makkah (berjalan)', 'Anwar Al Madinah 5*', 'Saudia Direct'],
            ['HJ-KH-40D', 'haji-khusus-40-hari', 'Haji Khusus 40 Hari', 'Hajj Special 40 Days', 'حج خاص 40 يوم', 'haji_khusus',
             'Program haji khusus F-economy: Makkah dekat, Madinah premium, mutawif resmi, makan 3x selama wukuf, pendamping medis.', 40, 125000000, 'Movenpick / Anjum', 'Hilton Madinah', 'Saudia / Garuda'],
            ['UMR-RAM-11D', 'umrah-ramadhan-11-hari', 'Umrah Ramadhan 11 Hari', 'Ramadan Umrah 11 Days', 'عمرة رمضان 11 يوم', 'umrah_plus',
             'Iftar & sahur disediakan, ifthar di Haram, program malam lailatul qadar, city tour Istanbul transit.', 11, 37500000, 'Al Kiswah Towers', 'Taiba Front', 'Turkish Airlines'],
        ];
        foreach ($packages as [$code, $slug, $nameId, $nameEn, $nameAr, $type, $descId, $days, $price, $hotel1, $hotel2, $airline]) {
            if (insert_ignore('packages', [
                'publicId' => 'pkg_' . strtolower($code), 'tenantId' => 1, 'code' => $code, 'slug' => $slug,
                'name' => $nameId, 'name_en' => $nameEn, 'name_ar' => $nameAr, 'type' => $type,
                'description' => $descId, 'description_en' => $descId, 'description_ar' => $descId,
                'durationDays' => $days, 'baseCurrency' => 'IDR', 'publishedPriceAmount' => $price,
                'hotelMakkah' => $hotel1, 'hotelMadinah' => $hotel2, 'airline' => $airline,
                'status' => 'published', 'createdAt' => $now, 'updatedAt' => $now,
            ])) {
                $stats['inserted']++;
            }
        }

        // ── Keberangkatan (kloter) ──
        $deps = [
            ['DEP-UMR9-0301', 1, 45, 28, date('Y-m-d 06:00:00', strtotime('+30 days')), 'open'],
            ['DEP-UMR12-0302', 2, 30, 17, date('Y-m-d 09:00:00', strtotime('+45 days')), 'open'],
            ['DEP-HJK40-0303', 3, 40, 40, date('Y-m-d 04:00:00', strtotime('+120 days')), 'closed'],
            ['DEP-RAM11-0304', 4, 38, 12, date('Y-m-d 08:00:00', strtotime('+60 days')), 'open'],
        ];
        foreach ($deps as [$code, $pkgId, $cap, $res, $date, $status]) {
            if (insert_ignore('departures', [
                'publicId' => 'dep_' . strtolower($code), 'tenantId' => 1, 'packageId' => $pkgId,
                'code' => $code, 'departureDate' => $date,
                'returnDate' => date('Y-m-d 23:59:00', strtotime($date . ' +' . ($pkgId === 3 ? 40 : 12) . ' days')),
                'capacity' => $cap, 'reserved' => $res, 'status' => $status,
                'salesCutoffAt' => date('Y-m-d 23:59:00', strtotime($date . ' -14 days')),
                'createdAt' => $now, 'updatedAt' => $now,
            ])) {
                $stats['inserted']++;
            }
        }

        // ── Readiness check kloter 1 (hanya bila tabel masih kosong) ──
        if ($empty('readiness_checks')) {
            $checks = [
                ['VISA', 'Visa & Nusuk terbit', 'ready', 1],
                ['TICKET', 'Tiket pesawat diterbitkan', 'ready', 1],
                ['HOTEL', 'Voucher hotel terkonfirmasi', 'at_risk', 0],
                ['KIT', 'Kit perlengkapan lengkap', 'ready', 0],
                ['MANASIK', 'Manasik bersama telah dilaksanakan', 'ready', 1],
                ['BUS', 'Bus & koordinator lapangan', 'blocked', 0],
            ];
            foreach ($checks as [$code, $label, $status, $hard]) {
                if (insert_ignore('readiness_checks', [
                    'departureId' => 1, 'checkCode' => $code, 'label' => $label,
                    'status' => $status, 'isHardBlocker' => $hard, 'ownerRole' => 'OPERASIONAL',
                    'notes' => null, 'updatedAt' => $now,
                ])) {
                    $stats['inserted']++;
                }
            }
        }

        // ── Agen ──
        $agents = [
            ['AG-001', 'Mitra Barokah Jakarta', 'rate_bps', 250, 2500000000, 200],
            ['AG-002', 'Mitra Cahaya Medan', 'tiered', 0, 1800000000, 200],
            ['AG-003', 'Mitra Amanah Makassar', 'fixed', 0, 900000000, 250],
        ];
        foreach ($agents as [$code, $name, $mode, $bps, $target, $tax]) {
            if (insert_ignore('agents', [
                'publicId' => 'agent_' . strtolower(str_replace('-', '', $code)), 'tenantId' => 1,
                'code' => $code, 'displayName' => $name, 'phone' => '+62 81' . random_int(100000000, 999999999),
                'commissionMode' => $mode, 'commissionRateBps' => $bps, 'commissionFixedAmount' => 1500000,
                'annualTargetAmount' => $target, 'taxBps' => $tax, 'status' => 'aktif', 'npwp' => null,
                'createdAt' => $now, 'updatedAt' => $now,
            ])) {
                $stats['inserted']++;
            }
        }
        insert_ignore('commission_structures', ['publicId' => 'cstr_1', 'tenantId' => 1, 'agentId' => 2, 'uplineAgentId' => 1, 'level' => 1, 'bps' => 50, 'active' => 1, 'note' => null, 'createdAt' => $now]);

        // Tingkat komisi bawaan (hanya bila tabel masih kosong)
        if ($empty('commission_tiers')) {
            insert_ignore('commission_tiers', ['tenantId' => 1, 'agentId' => null, 'name' => 'Silver', 'minBasisAmount' => 0, 'rateBps' => 200, 'active' => 1]);
            insert_ignore('commission_tiers', ['tenantId' => 1, 'agentId' => null, 'name' => 'Gold', 'minBasisAmount' => 1000000000, 'rateBps' => 250, 'active' => 1]);
            insert_ignore('commission_tiers', ['tenantId' => 1, 'agentId' => null, 'name' => 'Platinum', 'minBasisAmount' => 2500000000, 'rateBps' => 300, 'active' => 1]);
        }

        // ── Jamaah contoh ──
        $pilgrims = [
            ['Ahmad Hidayatullah', 'L', '1975-04-12', '+6281211110001', 'AY1234567', '2031-04-11'],
            ['Siti Maryam Khadijah', 'P', '1980-09-03', '+6281211110002', 'AY2345678', '2032-09-02'],
            ['Muhammad Rizki Pratama', 'L', '1992-01-25', '+6281211110003', 'AY3456789', '2030-01-24'],
            ['Fatimah Az-Zahra', 'P', '1988-11-17', '+6281211110004', 'AY4567890', '2033-11-16'],
            ['Abdullah Syafiq', 'L', '1968-06-08', '+6281211110005', 'AY5678901', '2029-06-07'],
            ['Khadijah Ummu Salamah', 'P', '1995-02-28', '+6281211110006', 'AY6789012', '2034-02-27'],
        ];
        $n = 0;
        foreach ($pilgrims as [$name, $gender, $birth, $phone, $passport, $expiry]) {
            $n++;
            if (insert_ignore('pilgrims', [
                'publicId' => 'pgr_seed_' . $n, 'tenantId' => 1, 'fullName' => $name, 'preferredName' => null,
                'gender' => $gender, 'birthDate' => $birth, 'phone' => $phone,
                'email' => 'jamaah' . $n . '@contoh.id', 'passportMasked' => 'AY' . substr($passport, 2, 3) . '****' . substr($passport, -1),
                'passportExpiry' => $expiry, 'emergencyContact' => 'Keluarga +62812****' . str_pad((string)$n, 4, '0', STR_PAD_LEFT),
                'recordStatus' => 'aktif', 'createdAt' => $now, 'updatedAt' => $now,
            ])) {
                $stats['inserted']++;
            }
            $docs = ['paspor', 'foto_4x6', 'ktp', 'kartu_vaksin', 'buku_manasik', 'visa'];
            $dstate = ['terverifikasi', 'terverifikasi', 'terverifikasi', 'diajukan', 'belum_ada', 'terverifikasi'];
            foreach ($docs as $i => $dt) {
                insert_ignore('document_items', [
                    'pilgrimId' => $n, 'docType' => $dt, 'status' => $dstate[$i],
                    'verifiedAt' => $dstate[$i] === 'terverifikasi' ? $now : null,
                    'expiryDate' => $dt === 'paspor' ? $expiry : null, 'notes' => null, 'updatedAt' => $now,
                ]);
            }
        }

        // ── Booking + invoice + pembayaran contoh ──
        $bookings = [
            ['MHU-' . $y . '-0001', 1, [1, 2], 'confirmed', null],
            ['MHU-' . $y . '-0002', 1, [3], 'pending_payment', 1],
            ['MHU-' . $y . '-0003', 2, [4, 5], 'confirmed', null],
            ['MHU-' . $y . '-0004', 2, [6], 'draft', 2],
            ['MHU-' . $y . '-0005', 3, [1], 'completed', null],
            ['MHU-' . $y . '-0006', 4, [3, 4], 'pending_payment', 3],
        ];
        $bi = 0;
        foreach ($bookings as [$code, $depId, $pilgrimIds, $status, $agentId]) {
            $bi++;
            $pkg = db()->query('SELECT p.publishedPriceAmount AS price, d.id AS depId FROM departures d JOIN packages p ON p.id=d.packageId WHERE d.id=' . $depId)->fetch();
            $price = (int)($pkg['price'] ?? 28500000);
            $gross = $price * count($pilgrimIds);
            $disc = $agentId !== null ? (int)round($gross * 0.03) : 0;
            $newBooking = insert_ignore('bookings', [
                'publicId' => 'bk_seed_' . $bi, 'tenantId' => 1, 'code' => $code, 'departureId' => $depId,
                'agentId' => $agentId, 'leadId' => null, 'status' => $status, 'currency' => 'IDR',
                'grossAmount' => $gross, 'discountAmount' => $disc, 'netAmount' => $gross - $disc,
                'createdByUserId' => null,
                'confirmedAt' => in_array($status, ['confirmed', 'completed']) ? $now : null,
                'createdAt' => $now, 'updatedAt' => $now,
            ]);
            if ($newBooking) {
                $stats['inserted']++;
            }
            if (!$newBooking) {
                continue; // booking sudah ada dari seed sebelumnya — lewati baris anaknya
            }
            $brow = db()->query("SELECT id, netAmount FROM bookings WHERE code='" . $code . "'")->fetch();
            if (!$brow) {
                continue;
            }
            $bid = (int)$brow['id'];
            foreach ($pilgrimIds as $pid) {
                insert_ignore('booking_pilgrims', [
                    'bookingId' => $bid, 'pilgrimId' => $pid, 'passengerType' => 'dewasa',
                    'priceAmount' => $price, 'status' => 'ikut',
                ]);
            }
            // Invoice untuk booking confirmed/completed/pending
            if ($status !== 'draft') {
                $invNo = 'INV-' . $y . '-000' . $bi;
                insert_ignore('invoices', [
                    'publicId' => 'inv_seed_' . $bi, 'tenantId' => 1, 'bookingId' => $bid, 'number' => $invNo,
                    'status' => $status === 'pending_payment' ? 'issued' : 'paid',
                    'currency' => 'IDR', 'subtotalAmount' => $gross, 'taxAmount' => 0,
                    'discountAmount' => $disc, 'totalAmount' => $gross - $disc,
                    'dueAt' => date('Y-m-d 23:59:00', strtotime('+7 days')), 'issuedAt' => $now,
                    'createdAt' => $now, 'updatedAt' => $now,
                ]);
                $inv = db()->query("SELECT id, totalAmount FROM invoices WHERE number='" . $invNo . "'")->fetch();
                insert_ignore('invoice_lines', [
                    'invoiceId' => (int)$inv['id'], 'lineNo' => 1,
                    'description' => 'Paket perjalanan ibadah — ' . $code, 'quantity' => count($pilgrimIds),
                    'unitPriceAmount' => $price, 'lineTotalAmount' => $gross,
                ]);
                if ($status === 'confirmed') {
                    // Bayar 50% DP
                    $paid = (int)round(($gross - $disc) * 0.5);
                    $rcpNo = 'RCP-' . $y . '-000' . $bi;
                    insert_ignore('receipts', [
                        'publicId' => 'rcp_seed_' . $bi, 'tenantId' => 1, 'bookingId' => $bid,
                        'invoiceId' => (int)$inv['id'], 'number' => $rcpNo, 'channel' => 'transfer_bca',
                        'providerRef' => null, 'amount' => $paid, 'currency' => 'IDR', 'receivedAt' => $now,
                        'verificationStatus' => 'reconciled', 'verifiedAt' => $now, 'note' => 'DP 50% seed',
                    ]);
                    insert_ignore('allocations', ['receiptId' => db()->query("SELECT id FROM receipts WHERE number='" . $rcpNo . "'")->fetch()['id'], 'invoiceId' => (int)$inv['id'], 'amount' => $paid, 'allocatedAt' => $now]);
                    // Komisi jika via agen
                    if ($agentId !== null) {
                        $ag = db()->query('SELECT commissionRateBps, commissionMode, commissionFixedAmount FROM agents WHERE id=' . $agentId)->fetch();
                        $rate = (int)($ag['commissionRateBps'] ?? 0);
                        $kom = ($ag['commissionMode'] ?? '') === 'fixed' ? (int)($ag['commissionFixedAmount'] ?? 0) : (int)round($paid * $rate / 10000);
                        insert_ignore('commissions', [
                            'publicId' => 'kms_seed_' . $bi, 'tenantId' => 1, 'agentId' => $agentId,
                            'bookingId' => $bid, 'receiptId' => null, 'number' => 'KMS-' . $y . '-000' . $bi,
                            'basisAmount' => $paid, 'rateBps' => $rate, 'amount' => $kom,
                            'status' => 'accrued', 'tierName' => null, 'accrualAt' => $now,
                            'paidAt' => null, 'payoutRef' => null, 'journalRef' => null,
                            'createdAt' => $now, 'updatedAt' => $now,
                        ]);
                    }
                }
            }
        }

        // ── Jurnal pembuka (double-entry seimbang) — baris anak hanya bila entri baru ──
        $je = 'JRN-' . $y . '-0001';
        $newEntry = insert_ignore('journal_entries', [
            'publicId' => 'jrn_seed_1', 'tenantId' => 1, 'number' => $je, 'entryDate' => $now,
            'memo' => 'Saldo pembuka awal tahun (seed demo)', 'source' => 'OPENING',
            'refType' => null, 'refId' => null, 'status' => 'posted', 'createdAt' => $now,
        ]);
        if ($newEntry) {
            $jid = (int)db()->query("SELECT id FROM journal_entries WHERE number='" . $je . "'")->fetch()['id'];
            $opening = [
                ['1-1100', 'Kas', 50000000, 0],
                ['1-1200', 'Bank BCA Operasional', 750000000, 0],
                ['1-1400', 'Uang Muka Penyelenggaraan (Makkah)', 1200000000, 0],
                ['2-3100', 'Modal Pemilik', 0, 2000000000],
            ];
            foreach ($opening as [$acode, $aname, $d, $c]) {
                insert_ignore('journal_lines', ['entryId' => $jid, 'accountCode' => $acode, 'accountName' => $aname, 'debit' => $d, 'credit' => $c]);
            }
        }

        // ── Chart of Accounts (COA standar haji & umrah — hanya bila kosong) ──
        if ($empty('accounts')) {
            $coa = [
                ['1-1100', 'Kas', 'aset', 'D'], ['1-1200', 'Bank BCA Operasional', 'aset', 'D'],
                ['1-1300', 'Piutang Jamaah', 'aset', 'D'], ['1-1400', 'Uang Muka Penyelenggaraan (Makkah)', 'aset', 'D'],
                ['1-1500', 'Persediaan Perlengkapan', 'aset', 'D'], ['1-1600', 'Peralatan Kantor', 'aset', 'D'],
                ['2-2100', 'Utang Supplier Makkah', 'kewajiban', 'K'], ['2-2200', 'Uang Muka Jamaah', 'kewajiban', 'K'],
                ['2-2300', 'Utang Pajak PPh 23', 'kewajiban', 'K'], ['2-2400', 'Utang Komisi Agen', 'kewajiban', 'K'],
                ['3-3100', 'Modal Pemilik', 'modal', 'K'], ['3-3200', 'Laba Ditahan', 'modal', 'K'],
                ['4-4100', 'Pendapatan Paket Umrah', 'pendapatan', 'K'], ['4-4200', 'Pendapatan Haji Khusus', 'pendapatan', 'K'],
                ['4-4300', 'Pendapatan Lain-lain', 'pendapatan', 'K'],
                ['5-5100', 'HPP Tiket', 'hpp', 'D'], ['5-5200', 'HPP Hotel', 'hpp', 'D'],
                ['5-5300', 'HPP Transportasi', 'hpp', 'D'], ['5-5400', 'HPP Perlengkapan', 'hpp', 'D'],
                ['5-5500', 'HPP Handling & Visa', 'hpp', 'D'],
                ['6-6100', 'Beban Gaji', 'beban', 'D'], ['6-6200', 'Beban Komisi Agen', 'beban', 'D'],
                ['6-6300', 'Beban Sewa Kantor', 'beban', 'D'], ['6-6400', 'Beban Pemasaran', 'beban', 'D'],
                ['6-6500', 'Beban Operasional', 'beban', 'D'], ['6-6600', 'Beban Pajak', 'beban', 'D'],
                ['6-6700', 'Beban Penyusutan', 'beban', 'D'], ['6-6800', 'Beban Lain-lain', 'beban', 'D'],
            ];
            foreach ($coa as [$code, $name, $cat, $nb]) {
                if (insert_ignore('accounts', ['tenantId' => 1, 'code' => $code, 'name' => $name, 'category' => $cat, 'normalBalance' => $nb, 'active' => 1])) {
                    $stats['inserted']++;
                }
            }
        }

        // ── Supplier, gudang, inventori ──
        $suppliers = [
            ['SUP-001', 'Anjum Hotel Makkah', 'hotel', 'SA'], ['SUP-002', 'Al Madinah Harmony', 'hotel', 'SA'],
            ['SUP-003', 'Saudia Cargo Jakarta', 'airline', 'ID'], ['SUP-004', 'Muassasah Transport Makkah', 'transport', 'SA'],
            ['SUP-005', 'PT Kit Haji Nusantara', 'perlengkapan', 'ID'],
        ];
        foreach ($suppliers as [$code, $name, $cat, $country]) {
            if (insert_ignore('suppliers', [
                'publicId' => 'sup_' . strtolower(str_replace('-', '', $code)), 'tenantId' => 1, 'code' => $code,
                'displayName' => $name, 'category' => $cat, 'contactName' => null, 'phone' => null,
                'country' => $country, 'contractNote' => null, 'status' => 'aktif', 'createdAt' => $now,
            ])) {
                $stats['inserted']++;
            }
        }
        if ($empty('warehouses')) {
            insert_ignore('warehouses', ['tenantId' => 1, 'code' => 'GDG-JKT', 'name' => 'Gudang Jakarta', 'active' => 1, 'createdAt' => $now]);
        }
        $items = [
            ['KIT-UMRAH-STD', 'Kit Umrah Standar', 'kit', 250, 300000], ['KIT-HAJI-PRM', 'Kit Haji Premium', 'kit', 120, 750000],
            ['KOPER-32IN', 'Koper 32 inci', 'perlengkapan', 80, 650000], ['MUKENA-PRM', 'Mukena Premium', 'merch', 150, 285000],
        ];
        $ii = 0;
        foreach ($items as [$sku, $name, $cat, $qty, $cost]) {
            $ii++;
            $newItem = insert_ignore('inventory_items', [
                'tenantId' => 1, 'sku' => $sku, 'name' => $name, 'category' => $cat, 'unit' => 'pcs',
                'qtyOnHand' => $qty, 'reorderPoint' => 10, 'unitCostAmount' => $cost,
                'status' => 'aktif', 'createdAt' => $now, 'updatedAt' => $now,
            ]);
            if ($newItem) {
                $stats['inserted']++;
                insert_ignore('stock_movements', [
                    'tenantId' => 1, 'itemId' => $ii, 'kind' => 'PENYESUAIAN', 'qty' => $qty,
                    'balanceAfter' => $qty, 'warehouseId' => 1, 'refType' => null, 'refId' => null,
                    'note' => 'Stok awal seed', 'actorName' => 'seed', 'occurredAt' => $now,
                ]);
            }
        }

        // ── Karyawan & kepatuhan ──
        $employees = [
            ['KRY-001', 'Ust. Hasan Basri', 'Pendamping Manasik', 'operasional', 8500000],
            ['KRY-002', 'Nur Aisyah', 'Staf Keuangan', 'keuangan', 6500000],
            ['KRY-003', 'Budi Santoso', 'Koordinator Lapangan', 'operasional', 7000000],
            ['KRY-004', 'Rina Kartika', 'Sales & CRM', 'pemasaran', 5500000],
        ];
        $ei = 0;
        foreach ($employees as [$no, $name, $pos, $dept, $salary]) {
            $ei++;
            if (insert_ignore('employees', [
                'publicId' => 'emp_seed_' . $ei, 'tenantId' => 1, 'employeeNo' => $no, 'fullName' => $name,
                'position' => $pos, 'department' => $dept, 'employmentType' => 'tetap',
                'joinDate' => date('Y-01-01'), 'baseSalaryAmount' => $salary, 'pph21TerBps' => 150,
                'bankAccountMasked' => '****' . str_pad((string)$ei, 4, '0', STR_PAD_LEFT), 'npwpMasked' => '**.***.***.X-###.###',
                'status' => 'aktif', 'note' => null, 'createdAt' => $now, 'updatedAt' => $now,
            ])) {
                $stats['inserted']++;
            }
        }
        if ($empty('licenses')) {
            insert_ignore('licenses', [
                'tenantId' => 1, 'orgName' => 'MHUTU Travel (contoh)', 'licenseType' => 'PPIU',
                'licenseNumber' => 'PPIU/U/2026/0001 (CONTOH)', 'issuedBy' => 'Kementerian Agama RI',
                'issuedAt' => date('Y-01-01'), 'expiresAt' => date('Y') . '-12-31 23:59:59',
                'status' => 'aktif', 'evidenceNote' => 'Data sintetis seed — ganti dengan data resmi Anda',
            ]);
        }
        if ($empty('compliance_items')) {
            insert_ignore('compliance_items', ['tenantId' => 1, 'title' => 'Rekap SPT Masa PPh 23 komisi agen', 'category' => 'laporan', 'dueDate' => date('Y-m-10'), 'status' => 'terbuka', 'ownerRole' => 'FINANCE', 'updatedAt' => $now]);
            insert_ignore('compliance_items', ['tenantId' => 1, 'title' => 'Audit keamanan data jamaah (pemetaan akses)', 'category' => 'privasi', 'dueDate' => date('Y-m-28'), 'status' => 'terbuka', 'ownerRole' => 'KEPATUHAN', 'updatedAt' => $now]);
        }
        insert_ignore('policy_items', [
            'publicId' => 'pol_seed_1', 'tenantId' => 1, 'code' => 'POL-' . $y . '-001',
            'title' => 'Dokumen wajib jamaah umrah (contoh sintetis)', 'jurisdiction' => 'id',
            'issuer' => 'Contoh — ganti dengan sumber resmi Anda', 'sourceUrl' => null, 'sourceVerifiedAt' => null,
            'category' => 'dokumen_jamaah', 'version' => 'v1.0', 'effectiveFrom' => date('Y-01-01'),
            'effectiveUntil' => null, 'nextReviewAt' => date('Y-06-01'), 'ownerRole' => 'KEPATUHAN',
            'status' => 'aktif', 'impactSummary' => 'Checklist dokumen jamaah & readiness kloter',
            'createdAt' => $now, 'updatedAt' => $now,
        ]);

        // ── FAQ & testimoni dari file seed ──
        foreach (['faqs', 'testimonials'] as $kind) {
            $file = MHUTU_ROOT . '/data/seed/' . $kind . '.json';
            if (is_file($file)) {
                $rows = json_decode((string)file_get_contents($file), true);
                if (is_array($rows)) {
                    $stats[$kind] = count($rows);
                }
            }
        }

        seed_default_settings();
    } catch (Throwable $e) {
        $stats['errors'][] = $e->getMessage();
        error_log('[MHUTU] seed_data error: ' . $e->getMessage());
    }
    return $stats;
}
