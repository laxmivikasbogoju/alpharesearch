# Compliance review before go-live

**For:** the Research Analyst and the Compliance Officer.

The website was built with **placeholder and template content**. Nothing below has been reviewed by a compliance professional. Every item must be checked against the current SEBI (Research Analysts) Regulations, 2014, as amended, and the SEBI circulars in force on the go-live date, then ticked off.

Where to change things:
- **Settings:** Admin console → *Settings*. Changes take effect immediately and are audit-logged.
- **Pages:** Admin console → *Disclosures & policies*. Every save is versioned.
- **`.env`:** the server configuration file. A developer runs `php artisan config:cache` after any change.
- **Code:** needs a developer and a redeploy.

---

## 1. Registration and identity (Settings)

All of these currently show **demo values** such as `INH000000000`.

- [ ] Registered name (as on the SEBI certificate) and brand name
- [ ] SEBI registration number (`INH…`), type (Individual / Non-individual) and validity
- [ ] BSE enlistment number
- [ ] Registered office address, email, phone, WhatsApp number
- [ ] Compliance Officer: name, email, phone
- [ ] Grievance Officer: name, email
- [ ] Annual compliance audit status text (shown in the footer and on the disclosures page)
- [ ] Research disclosure note shown under every recommendation
- [ ] Analyst profile on the home page:
  - qualifications (e.g. NISM Series XV)
  - years of experience
  - bio
  - photo URL

  These currently show bracketed placeholders.
- [ ] Social links (leave blank to hide)

## 2. Regulatory pages (Disclosures & policies)

Each page is a **template** marked *REVIEW WITH COMPLIANCE*. The admin list flags pages still containing that marker.

| Page | URL | Points to confirm |
|---|---|---|
| Disclosures | `/disclosures` | All disclosures required by the RA Regulations: conflicts of interest, holdings, terms of compensation, disciplinary history, use of AI tools (if any), etc. |
| Investor Charter | `/investor-charter` | Must match the **SEBI-prescribed Investor Charter for RAs**, word for word, in its latest version |
| Terms of Usage | `/terms` | Scope of service, client obligations, termination |
| MITC | `/mitc` | Must follow the **SEBI/industry-standard MITC format** for RAs; confirm the exact prescribed wording and that it is shown and accepted before payment (it is) |
| Disclaimer | `/disclaimer` | Also shown in the entry gate. **When the disclaimer text changes, bump `RA_DISCLAIMER_VERSION` in `.env`** so every visitor sees the gate again |
| Privacy Policy | `/privacy` | Review against the Digital Personal Data Protection Act, 2023: purposes, retention, grievance contact for data requests |
| Refund Policy | `/refund-policy` | Must be consistent with the RA fee and refund rules (e.g. pro-rata refunds on termination) |
| CeFCoM payment instructions (internal page shown at checkout) | checkout page | Confirm the actual CeFCoM / BSE payment process, steps and the information link (`RA_CEFCOM_INFO_URL`, currently the BSE home page) |

**Important behaviour:** Terms, MITC, Investor Charter and Disclaimer are **consents**. Any saved edit creates a new version, and **every client must re-accept it at their next login** before continuing. Finish your edits before inviting clients, and batch later changes.

## 3. Regulator details (code: `config/ra.php` → `regulator`)

These appear on the grievance desk, footer and pages. They are not in Settings because they rarely change.

- [ ] SEBI head-office address
- [ ] SEBI toll-free numbers (currently `1800 266 7575` and `1800 22 7575`)
- [ ] SCORES URL (`https://scores.sebi.gov.in`) and SMART ODR URL (`https://smartodr.in`)
- [ ] SEBI investor website and cybercrime helpline (1930 / cybercrime.gov.in)
- [ ] **F&O risk statement:** currently *"9 out of 10 individual traders in the equity Futures & Options segment incurred net losses (SEBI study, FY2022–FY2024)."* Use the wording and study period SEBI currently prescribes.
- [ ] The standard line *"Investment in securities market are subject to market risks…"* and the *"Registration granted by SEBI… in no way guarantee…"* statement: confirm the exact wording.

## 4. Fees, plans and invoices

- [ ] Plan fees, durations and descriptions (Admin → Plans). The seeded plans are examples.
- [ ] Fees are within the **current fee limits** for individual/HUF clients (the per-family annual cap) and the **maximum advance-fee period**. Plan durations above that period should not be sold.
- [ ] Suitability: the F&O plan requires an *aggressive* risk profile. Conservative and moderate clients may still buy it **after acknowledging a warning**; this was your decision. Confirm that this approach is acceptable to your Compliance Officer.
- [ ] Invoices are numbered `AR/2026-27/000001`, gap-free per financial year (prefix `RA_INVOICE_PREFIX`).
- [ ] You are **not GST-registered**, so invoices carry no GST and the plans have 0% GST. If you register later:
  - set `RA_GSTIN`
  - set each plan's GST %
  - have your CA confirm the SAC code printed on tax invoices (currently `998399`) and the invoice wording
- [ ] Confirm the fee receipt/invoice content with your CA.

## 5. KYC and risk profiling

- [ ] **KYC process:** clients enter their PAN; staff check it on the KRA portal and mark it Verified / Rejected / Not found (Admin → Clients → *Set KYC status*). Confirm this manual check, and the evidence you keep of it, meet your KYC obligations. An API integration can be added later (`KRA_DRIVER=api`; stub only).
- [ ] Payment is blocked until KYC is verified (`KRA_REQUIRED_BEFORE_PAYMENT=true`). Keep this on unless your Compliance Officer advises otherwise.
- [ ] **Risk questionnaire** (`config/risk_profile.php`, version `v1`):
  - 8 questions, scored into Conservative / Moderate / Aggressive
  - a "sell everything on a loss" answer caps the result at Conservative
  - no market experience caps it at Moderate

  Review the questions, scores and bands. Raise the version whenever you change them; each client's answers and version are stored.
- [ ] Mobile OTP verification is **off** (`MOBILE_OTP_DRIVER=disabled`). Decide whether you need it; an SMS provider must be integrated first.

## 6. Research and recommendations

- [ ] Each call records the instrument, action, entry range, target(s), stop-loss, horizon and rationale, plus an optional call-specific disclosure (e.g. holdings).
- [ ] Confirm these fields cover what must be disclosed with each recommendation.
- [ ] Published calls **cannot be edited or deleted**. Changes are added as timestamped updates, and withdrawals require a reason and keep the record. Confirm this meets your record-keeping requirements.
- [ ] The "new research" email to subscribers deliberately contains **no levels**, only a link to the dashboard. Keep it that way.

## 7. Grievances

- [ ] Acknowledgement and resolution timelines (Settings; currently 7 and 21 days). Match them to current SEBI requirements.
- [ ] **Monthly complaint data:**
  - the table for the previous month is generated automatically on the **1st of each month**
  - SEBI expects it to be published **by the 7th**, so check it on the website by then each month
  - correct it in Admin → *Complaint stats (public)* if needed; manual corrections are never overwritten
- [ ] Annual (financial-year) complaint table: check its layout matches the prescribed format.
- [ ] Complaints received outside the website (email, SCORES, letters) must be logged in Admin → Complaints, so they count in the published figures.

## 8. Records, security and data

- [ ] **Retention:**
  - Login logs and the audit log are never deleted.
  - Recommendations cannot be hard-deleted.
  - Clients cannot delete their accounts online.

  Confirm a **5-year retention policy** and when (if ever) to purge.
- [ ] **Backups** run daily on the server. Someone must be responsible for downloading an **off-server copy** at least weekly and keeping yearly archives (see DEPLOY_HOSTINGER.md). Set `BACKUP_ARCHIVE_PASSWORD`.
- [ ] **`APP_KEY`:** PAN, date of birth and address are encrypted with it. Store it in a password manager owned by the business, not by an individual.
- [ ] Every admin uses 2FA, which is enforced, and has their own account. Add accounts with `php artisan ra:make-admin`; never share logins.
- [ ] Review the client-facing email texts (payment, KYC, complaint and renewal emails in `resources/views/mail/`).
- [ ] Cookie/consent banner: the site sets only essential cookies (session, CSRF, disclaimer acknowledgement) and has no analytics. If you add analytics later, add consent.

## 9. Before you announce the site

- [ ] All boxes above ticked and signed off by the Compliance Officer (name, date).
- [ ] A full test run completed with a real email address: registration, onboarding, CeFCoM payment, verification, invoice, dashboard and complaint.
- [ ] Security headers check (securityheaders.com) and SSL check (ssllabs.com) both pass.
