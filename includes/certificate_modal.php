<?php
/**
 * SEAIT NSTP – Reusable Certificate Preview & Download Modal
 * Supports:
 * 1. Hour Completion Certificate Template (hour_completion)
 * 2. Community Activity Certificate Template (community_activity — adapts to outreach, literacy, drill, seminar, community_engagement)
 * 3. Uploaded Certificate / Document Preview before downloading (uploaded_file)
 */
?>
<!-- Global Certificate Preview & Download Modal -->
<div class="modal-backdrop" id="seaitCertificateModal">
    <div class="modal-card" style="max-width:1060px;width:96%;">
        <div class="modal-header no-print">
            <h3 class="modal-title" id="seaitCertModalTitle">
                <i class="fa-solid fa-award" style="color:#F59E0B;margin-right:8px;"></i>Certificate Preview
            </h3>
            <button type="button" class="modal-close-btn" data-close-modal="seaitCertificateModal">&times;</button>
        </div>
        <div class="modal-body" id="seaitCertModalBody" style="padding:16px;background:var(--bg-surface);overflow-y:auto;"></div>
        <div class="modal-footer no-print" id="seaitCertModalFooter">
            <button type="button" class="btn btn-secondary" data-close-modal="seaitCertificateModal">Close Preview</button>
            <button type="button" class="btn btn-secondary" id="seaitCertPrintBtn" onclick="printCurrentCertificate()">
                <i class="fa-solid fa-print"></i> Print / Save PDF
            </button>
            <button type="button" class="btn btn-primary" id="seaitCertDownloadBtn" onclick="downloadCurrentCertificateImage()">
                <i class="fa-solid fa-download"></i> Download Certificate
            </button>
        </div>
    </div>
</div>

<style>
.seait-cert-paper {
    position: relative;
    background: #fffdf9;
    color: #1e293b;
    border: 10px double #991b1b;
    outline: 2px solid #d97706;
    outline-offset: -16px;
    border-radius: 8px;
    padding: 30px 36px 24px;
    text-align: center;
    font-family: 'Poppins', Georgia, serif;
    box-shadow: 0 14px 36px rgba(0, 0, 0, 0.35);
    overflow: hidden;
    width: 100%;
    box-sizing: border-box;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}
@media (min-width: 860px) {
    .seait-cert-paper {
        aspect-ratio: 1.414 / 1;
        min-height: 580px;
        padding: 34px 44px 26px;
    }
}
.cert-corner {
    position: absolute;
    font-size: 15px;
    line-height: 1;
    color: #d97706;
    z-index: 2;
    pointer-events: none;
    user-select: none;
}
.cert-corner-tl { top: 12px; left: 16px; }
.cert-corner-tr { top: 12px; right: 16px; }
.cert-corner-bl { bottom: 12px; left: 16px; }
.cert-corner-br { bottom: 12px; right: 16px; }
.seait-cert-watermark {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 280px;
    height: 280px;
    opacity: 0.05;
    pointer-events: none;
    object-fit: contain;
}
.seait-cert-header {
    position: relative;
    z-index: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 4px;
    border-bottom: 2px solid rgba(153, 27, 27, 0.2);
    padding-bottom: 14px;
}
.seait-cert-logo {
    width: 64px;
    height: 64px;
    object-fit: contain;
    margin-bottom: 4px;
}
.seait-cert-rep {
    font-size: 0.7rem;
    font-weight: 700;
    letter-spacing: 1.4px;
    text-transform: uppercase;
    color: #991b1b;
}
.seait-cert-school {
    font-size: 1.15rem;
    font-weight: 900;
    color: #0f172a;
    letter-spacing: 0.4px;
    line-height: 1.2;
}
.seait-cert-addr {
    font-size: 0.72rem;
    color: #475569;
    font-weight: 600;
}
.seait-cert-office {
    display: inline-block;
    margin-top: 4px;
    padding: 3px 14px;
    border-radius: 999px;
    background: #fef2f2;
    border: 1px solid #fecaca;
    color: #991b1b;
    font-size: 0.68rem;
    font-weight: 800;
    letter-spacing: 1px;
    text-transform: uppercase;
}
.seait-cert-banner {
    position: relative;
    z-index: 1;
    margin: 18px auto 10px;
}
.seait-cert-type-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 14px;
    border-radius: 999px;
    font-size: 0.7rem;
    font-weight: 800;
    letter-spacing: 1px;
    text-transform: uppercase;
    margin-bottom: 6px;
}
.seait-cert-main-heading {
    font-size: clamp(1.25rem, 3.2vw, 1.85rem);
    font-weight: 900;
    color: #7f1d1d;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    line-height: 1.15;
}
.seait-cert-present-line {
    font-size: 0.8rem;
    font-style: italic;
    color: #475569;
    margin: 10px 0 6px;
}
.seait-cert-recipient {
    font-size: clamp(1.2rem, 3vw, 1.7rem);
    font-weight: 900;
    color: #0f172a;
    border-bottom: 2px solid #d97706;
    display: inline-block;
    padding: 0 24px 4px;
    margin: 4px 0 8px;
    letter-spacing: 0.5px;
}
.seait-cert-recipient-meta {
    font-size: 0.78rem;
    font-weight: 700;
    color: #334155;
    margin-bottom: 12px;
}
.seait-cert-citation {
    position: relative;
    z-index: 1;
    max-width: 780px;
    width: 88%;
    margin: 0 auto;
    font-size: 0.86rem;
    line-height: 1.6;
    color: #1e293b;
}
.seait-cert-metrics-row {
    position: relative;
    z-index: 1;
    display: flex;
    justify-content: center;
    flex-wrap: wrap;
    gap: 12px;
    margin: 16px auto;
}
.seait-cert-metric-box {
    padding: 8px 16px;
    border-radius: 10px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    box-shadow: 0 2px 6px rgba(15, 23, 42, 0.05);
    min-width: 135px;
}
.seait-cert-metric-label {
    font-size: 0.65rem;
    font-weight: 700;
    text-transform: uppercase;
    color: #64748b;
    letter-spacing: 0.5px;
}
.seait-cert-metric-val {
    font-size: 0.92rem;
    font-weight: 900;
    color: #0f172a;
    margin-top: 2px;
}
.seait-cert-signatories {
    position: relative;
    z-index: 1;
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 24px;
    margin-top: 26px;
    padding-top: 14px;
}
.seait-cert-sig-block {
    display: flex;
    flex-direction: column;
    align-items: center;
}
.seait-cert-sig-name {
    font-size: 0.86rem;
    font-weight: 800;
    color: #0f172a;
    border-bottom: 1.5px solid #334155;
    padding: 0 18px 3px;
    min-width: 180px;
}
.seait-cert-sig-role {
    font-size: 0.7rem;
    font-weight: 600;
    color: #64748b;
    margin-top: 4px;
}
.seait-cert-serial-bar {
    position: relative;
    z-index: 1;
    margin-top: 18px;
    padding-top: 10px;
    border-top: 1px dashed #cbd5e1;
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 8px;
    font-size: 0.68rem;
    color: #64748b;
    font-weight: 600;
}
@media (max-width: 640px) {
    .seait-cert-paper {
        padding: 20px 14px;
    }
    .seait-cert-signatories {
        grid-template-columns: 1fr;
        gap: 16px;
    }
}
</style>

<script>
window.currentSeaitCertConfig = null;

function getActivityCertificateTheme(activityType) {
    const map = {
        outreach_program: {
            badge: 'NSTP Community Outreach Program',
            heading: 'Certificate of Outreach Participation',
            color: '#059669',
            bg: '#ecfdf5',
            border: '#a7f3d0',
            verb: 'actively participating in the NSTP Community Outreach Program'
        },
        literacy_activity: {
            badge: 'NSTP Literacy Training Service',
            heading: 'Certificate of Literacy Service',
            color: '#2563eb',
            bg: '#eff6ff',
            border: '#bfdbfe',
            verb: 'rendering dedicated instruction and service during the NSTP Literacy Activity'
        },
        drill: {
            badge: 'NSTP Disaster Preparedness & Safety Drill',
            heading: 'Certificate of Drill & Readiness Training',
            color: '#d97706',
            bg: '#fffbeb',
            border: '#fde68a',
            verb: 'completing the field readiness and emergency response training during the NSTP Drill'
        },
        seminar: {
            badge: 'NSTP Leadership & Civic Welfare Seminar',
            heading: 'Certificate of Seminar Completion',
            color: '#7c3aed',
            bg: '#f5f3ff',
            border: '#ddd6fe',
            verb: 'attending and completing the NSTP Civic Welfare & Leadership Seminar'
        },
        community_engagement: {
            badge: 'NSTP Barangay Immersion & Engagement',
            heading: 'Certificate of Community Engagement',
            color: '#dc2626',
            bg: '#fef2f2',
            border: '#fecaca',
            verb: 'actively engaging in barangay civic welfare and immersion during'
        }
    };
    return map[activityType] || {
        badge: 'NSTP Community Service Activity',
        heading: 'Certificate of Participation',
        color: '#991b1b',
        bg: '#fef2f2',
        border: '#fecaca',
        verb: 'actively participating in the scheduled NSTP Community Activity'
    };
}

function openCertificatePreviewModal(config) {
    window.currentSeaitCertConfig = config || {};
    const body = document.getElementById('seaitCertModalBody');
    const titleEl = document.getElementById('seaitCertModalTitle');
    const printBtn = document.getElementById('seaitCertPrintBtn');
    const dlBtn = document.getElementById('seaitCertDownloadBtn');
    const baseUrl = window.SEAIT_BASE_URL || '';
    const logoUrl = `${baseUrl}/assets/images/seait_logo.png`;

    if (config.type === 'uploaded_file') {
        titleEl.innerHTML = `<i class="fa-solid fa-eye" style="color:var(--accent-cyan);margin-right:8px;"></i>Preview: ${escapeHtml(config.title || 'Document')}`;
        if (printBtn) printBtn.style.display = 'none';
        if (dlBtn) {
            dlBtn.onclick = () => { window.location.href = config.download_url; };
            dlBtn.innerHTML = `<i class="fa-solid fa-download"></i> Download File`;
        }
        const ext = (config.file_ext || '').toLowerCase();
        const isImg = ['jpg', 'jpeg', 'png', 'webp', 'gif'].includes(ext);
        const isPdf = ext === 'pdf';

        let previewHtml = '';
        if (isImg) {
            previewHtml = `<div style="text-align:center;padding:10px;"><img src="${escapeHtml(config.file_url)}" alt="Preview" style="max-width:100%;max-height:68vh;border-radius:12px;border:1px solid var(--border-color);"></div>`;
        } else if (isPdf) {
            previewHtml = `<iframe src="${escapeHtml(config.file_url)}" style="width:100%;height:68vh;border:1px solid var(--border-color);border-radius:12px;background:#fff;"></iframe>`;
        } else {
            previewHtml = `
                <div class="empty-state" style="padding:36px 20px;">
                    <div class="empty-state-icon"><i class="fa-solid fa-file-lines"></i></div>
                    <h3>${escapeHtml(config.title || config.file_name || 'Document')}</h3>
                    <p style="color:var(--text-muted);font-size:.82rem;">File Type: ${escapeHtml(ext.toUpperCase() || 'FILE')} — Click Download File below to save a copy.</p>
                </div>
            `;
        }
        body.innerHTML = previewHtml;
        openModal('seaitCertificateModal');
        return;
    }

    if (printBtn) printBtn.style.display = 'inline-flex';
    if (dlBtn) {
        dlBtn.onclick = downloadCurrentCertificateImage;
        dlBtn.innerHTML = `<i class="fa-solid fa-download"></i> Download Certificate`;
    }

    const issueDate = config.issue_date || new Date().toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' });

    if (config.type === 'hour_completion') {
        titleEl.innerHTML = `<i class="fa-solid fa-award" style="color:#F59E0B;margin-right:8px;"></i>NSTP Hour Completion Certificate Preview`;
        const completedHrs = Number(config.service_hours || 0);
        const requiredHrs = Number(config.required_hours || 54);
        const pct = requiredHrs > 0 ? Math.min(100, Math.round((completedHrs / requiredHrs) * 100)) : 100;
        const statusLabel = config.compliance_status || (completedHrs >= requiredHrs ? 'COMPLETE' : 'IN PROGRESS');
        const serialNo = config.serial_no || `SEAIT-NSTP-HC-${new Date().getFullYear()}-${String(config.student_id || '0001').padStart(4, '0')}`;

        body.innerHTML = `
            <div class="seait-cert-paper" id="seaitPrintableCertSheet">
                <span class="cert-corner cert-corner-tl">&#10022;</span>
                <span class="cert-corner cert-corner-tr">&#10022;</span>
                <span class="cert-corner cert-corner-bl">&#10022;</span>
                <span class="cert-corner cert-corner-br">&#10022;</span>
                <img src="${logoUrl}" alt="" class="seait-cert-watermark">
                <div class="seait-cert-header">
                    <img src="${logoUrl}" alt="SEAIT Seal" class="seait-cert-logo">
                    <div class="seait-cert-rep">Republic of the Philippines &bull; Republic Act No. 9163</div>
                    <div class="seait-cert-school">SOUTH EAST ASIAN INSTITUTE OF TECHNOLOGY, INC.</div>
                    <div class="seait-cert-addr">National Highway, Brgy. Crossing Rubber, Tupi, South Cotabato</div>
                    <div class="seait-cert-office">Office of the National Service Training Program (NSTP)</div>
                </div>

                <div class="seait-cert-banner">
                    <div class="seait-cert-type-pill" style="background:#fef3c7;border:1px solid #fde68a;color:#b45309;">
                        <i class="fa-solid fa-hourglass-check"></i> Official Service Hour Completion Record
                    </div>
                    <div class="seait-cert-main-heading">Certificate of Hour Completion</div>
                </div>

                <div class="seait-cert-present-line">This official certificate is proudly presented to</div>
                <div class="seait-cert-recipient">${escapeHtml(config.student_name || 'NSTP Trainee')}</div>
                <div class="seait-cert-recipient-meta">
                    Student ID: <strong>${escapeHtml(config.student_id_number || 'N/A')}</strong> &bull;
                    Block &amp; Component: <strong>${escapeHtml(config.block_name || 'NSTP')} (${escapeHtml(config.component || 'CWTS')})</strong>
                </div>

                <p class="seait-cert-citation">
                    for satisfactorily rendering and logging a cumulative total of
                    <strong style="color:#991b1b;">${completedHrs} NSTP Community Service Hours</strong>
                    (out of the required <strong>${requiredHrs} hours</strong>) in accordance with the Civic Welfare, Literacy, and Community Immersion mandate of the <strong>National Service Training Program (RA 9163)</strong> at South East Asian Institute of Technology, Inc.
                </p>

                <div class="seait-cert-metrics-row">
                    <div class="seait-cert-metric-box">
                        <div class="seait-cert-metric-label">Credited Hours</div>
                        <div class="seait-cert-metric-val" style="color:#059669;">${completedHrs} / ${requiredHrs} hrs (${pct}%)</div>
                    </div>
                    <div class="seait-cert-metric-box">
                        <div class="seait-cert-metric-label">Attendance Standing</div>
                        <div class="seait-cert-metric-val">${escapeHtml(String(config.attendance_pct ?? 100))}%</div>
                    </div>
                    <div class="seait-cert-metric-box">
                        <div class="seait-cert-metric-label">Compliance Status</div>
                        <div class="seait-cert-metric-val" style="color:#991b1b;">${escapeHtml(statusLabel.toUpperCase())}</div>
                    </div>
                </div>

                <div class="seait-cert-signatories">
                    <div class="seait-cert-sig-block">
                        <div class="seait-cert-sig-name">${escapeHtml(config.instructor_name || 'Assigned NSTP Instructor')}</div>
                        <div class="seait-cert-sig-role">NSTP Block Instructor</div>
                    </div>
                    <div class="seait-cert-sig-block">
                        <div class="seait-cert-sig-name">${escapeHtml(config.coordinator_name || 'NSTP Office Administrator')}</div>
                        <div class="seait-cert-sig-role">NSTP Coordinator / Director</div>
                    </div>
                </div>

                <div class="seait-cert-serial-bar">
                    <span>Certificate No.: <strong>${escapeHtml(serialNo)}</strong></span>
                    <span>Date Issued: <strong>${escapeHtml(issueDate)}</strong></span>
                </div>
            </div>
        `;
        openModal('seaitCertificateModal');
        return;
    }

    // Default: Community Activity Certificate (community_activity)
    const theme = getActivityCertificateTheme(config.activity_type || 'outreach_program');
    titleEl.innerHTML = `<i class="fa-solid fa-certificate" style="color:${theme.color};margin-right:8px;"></i>${escapeHtml(theme.heading)} Preview`;
    const serialNo = config.serial_no || `SEAIT-NSTP-CA-${new Date().getFullYear()}-${String(config.activity_id || '01').padStart(3, '0')}`;

    body.innerHTML = `
        <div class="seait-cert-paper" id="seaitPrintableCertSheet" style="border-color:${theme.color};">
            <span class="cert-corner cert-corner-tl" style="color:${theme.color};">&#10022;</span>
            <span class="cert-corner cert-corner-tr" style="color:${theme.color};">&#10022;</span>
            <span class="cert-corner cert-corner-bl" style="color:${theme.color};">&#10022;</span>
            <span class="cert-corner cert-corner-br" style="color:${theme.color};">&#10022;</span>
            <img src="${logoUrl}" alt="" class="seait-cert-watermark">
            <div class="seait-cert-header">
                <img src="${logoUrl}" alt="SEAIT Seal" class="seait-cert-logo">
                <div class="seait-cert-rep">Republic of the Philippines &bull; Republic Act No. 9163</div>
                <div class="seait-cert-school">SOUTH EAST ASIAN INSTITUTE OF TECHNOLOGY, INC.</div>
                <div class="seait-cert-addr">National Highway, Brgy. Crossing Rubber, Tupi, South Cotabato</div>
                <div class="seait-cert-office">Office of the National Service Training Program (NSTP)</div>
            </div>

            <div class="seait-cert-banner">
                <div class="seait-cert-type-pill" style="background:${theme.bg};border:1px solid ${theme.border};color:${theme.color};">
                    <i class="fa-solid fa-hands-holding-circle"></i> ${escapeHtml(theme.badge)}
                </div>
                <div class="seait-cert-main-heading" style="color:${theme.color};">${escapeHtml(theme.heading)}</div>
            </div>

            <div class="seait-cert-present-line">This certificate is proudly awarded to</div>
            <div class="seait-cert-recipient">${escapeHtml(config.student_name || config.block_name || 'NSTP Participant')}</div>
            <div class="seait-cert-recipient-meta">
                ${config.student_id_number ? `Student ID: <strong>${escapeHtml(config.student_id_number)}</strong> &bull; ` : ''}
                Block: <strong>${escapeHtml(config.block_name || 'All Handled Blocks')}</strong>
            </div>

            <p class="seait-cert-citation">
                for ${escapeHtml(theme.verb)} entitled
                <strong style="color:${theme.color};">"${escapeHtml(config.activity_title || 'NSTP Community Activity')}"</strong>
                held on <strong>${escapeHtml(config.activity_date || issueDate)}</strong> at
                <strong>${escapeHtml(config.venue || 'Tupi, South Cotabato')}</strong>, earning a credit of
                <strong>${Number(config.service_hours || 4)} NSTP Service Hours</strong>.
            </p>

            <div class="seait-cert-metrics-row">
                <div class="seait-cert-metric-box">
                    <div class="seait-cert-metric-label">Activity Type</div>
                    <div class="seait-cert-metric-val" style="color:${theme.color};">${escapeHtml(config.activity_type_label || theme.badge)}</div>
                </div>
                <div class="seait-cert-metric-box">
                    <div class="seait-cert-metric-label">Venue / Location</div>
                    <div class="seait-cert-metric-val">${escapeHtml(config.venue || 'Tupi, South Cotabato')}</div>
                </div>
                <div class="seait-cert-metric-box">
                    <div class="seait-cert-metric-label">Credited Hours</div>
                    <div class="seait-cert-metric-val" style="color:#059669;">+${Number(config.service_hours || 4)} Service Hrs</div>
                </div>
            </div>

            <div class="seait-cert-signatories">
                <div class="seait-cert-sig-block">
                    <div class="seait-cert-sig-name">${escapeHtml(config.instructor_name || 'NSTP Activity Facilitator')}</div>
                    <div class="seait-cert-sig-role">NSTP Instructor / Facilitator</div>
                </div>
                <div class="seait-cert-sig-block">
                    <div class="seait-cert-sig-name">${escapeHtml(config.coordinator_name || 'NSTP Office Administrator')}</div>
                    <div class="seait-cert-sig-role">NSTP Coordinator / Director</div>
                </div>
            </div>

            <div class="seait-cert-serial-bar">
                <span>Certificate No.: <strong>${escapeHtml(serialNo)}</strong></span>
                <span>Activity Date: <strong>${escapeHtml(config.activity_date || issueDate)}</strong></span>
            </div>
        </div>
    `;
    openModal('seaitCertificateModal');
}

function printCurrentCertificate() {
    const sheet = document.getElementById('seaitPrintableCertSheet');
    if (!sheet) {
        window.print();
        return;
    }
    const win = window.open('', '_blank', 'width=1120,height=800');
    if (!win) {
        window.print();
        return;
    }
    const cfg = window.currentSeaitCertConfig || {};
    const isHourCert = cfg.type === 'hour_completion';
    const themeColor = isHourCert ? '#991b1b' : (getActivityCertificateTheme(cfg.activity_type || 'outreach_program').color || '#991b1b');

    win.document.write(`
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <title>SEAIT NSTP Certificate</title>
            <link rel="preconnect" href="https://fonts.googleapis.com">
            <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
            <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,400;0,500;0,600;0,700;0,800;0,900;1,400;1,600&display=swap" rel="stylesheet">
            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
            <style>
                @page {
                    size: landscape;
                    margin: 0 !important;
                }
                * {
                    -webkit-print-color-adjust: exact !important;
                    print-color-adjust: exact !important;
                    box-sizing: border-box !important;
                }
                html, body {
                    width: 100vw !important;
                    height: 100vh !important;
                    min-width: 100vw !important;
                    min-height: 100vh !important;
                    max-width: 100vw !important;
                    max-height: 100vh !important;
                    margin: 0 !important;
                    padding: 0 !important;
                    overflow: hidden !important;
                    background: #fffdf9 !important;
                    font-family: 'Poppins', Georgia, serif;
                }
                .seait-cert-paper {
                    position: relative !important;
                    width: 100vw !important;
                    height: 100vh !important;
                    min-width: 100vw !important;
                    min-height: 100vh !important;
                    max-width: none !important;
                    max-height: none !important;
                    margin: 0 !important;
                    background: #fffdf9 !important;
                    color: #1e293b !important;
                    border: 14px double ${themeColor} !important;
                    outline: 3px solid #d97706 !important;
                    outline-offset: -20px !important;
                    border-radius: 0 !important;
                    box-shadow: none !important;
                    padding: 22px 42px 18px !important;
                    text-align: center !important;
                    box-sizing: border-box !important;
                    display: flex !important;
                    flex-direction: column !important;
                    justify-content: space-between !important;
                    overflow: hidden !important;
                    page-break-inside: avoid !important;
                    break-inside: avoid !important;
                    page-break-after: avoid !important;
                    break-after: avoid !important;
                }
                .cert-corner {
                    position: absolute !important;
                    font-size: 16px !important;
                    line-height: 1 !important;
                    z-index: 2 !important;
                    pointer-events: none !important;
                    user-select: none !important;
                }
                .cert-corner-tl { top: 12px !important; left: 16px !important; }
                .cert-corner-tr { top: 12px !important; right: 16px !important; }
                .cert-corner-bl { bottom: 12px !important; left: 16px !important; }
                .cert-corner-br { bottom: 12px !important; right: 16px !important; }
                .seait-cert-watermark {
                    position: absolute !important;
                    top: 50% !important;
                    left: 50% !important;
                    transform: translate(-50%, -50%) !important;
                    width: 320px !important;
                    height: 320px !important;
                    opacity: 0.05 !important;
                    pointer-events: none !important;
                    object-fit: contain !important;
                }
                .seait-cert-header {
                    position: relative !important;
                    z-index: 1 !important;
                    display: flex !important;
                    flex-direction: column !important;
                    align-items: center !important;
                    gap: 2px !important;
                    border-bottom: 2px solid rgba(153, 27, 27, 0.2) !important;
                    padding-bottom: 8px !important;
                }
                .seait-cert-logo {
                    width: 58px !important;
                    height: 58px !important;
                    object-fit: contain !important;
                    margin-bottom: 2px !important;
                }
                .seait-cert-rep {
                    font-size: 0.68rem !important;
                    font-weight: 700 !important;
                    letter-spacing: 1.4px !important;
                    text-transform: uppercase !important;
                    color: #991b1b !important;
                }
                .seait-cert-school {
                    font-size: 1.18rem !important;
                    font-weight: 900 !important;
                    color: #0f172a !important;
                    letter-spacing: 0.5px !important;
                    line-height: 1.2 !important;
                }
                .seait-cert-addr {
                    font-size: 0.72rem !important;
                    color: #475569 !important;
                    font-weight: 600 !important;
                }
                .seait-cert-office {
                    display: inline-block !important;
                    margin-top: 3px !important;
                    padding: 2px 14px !important;
                    border-radius: 999px !important;
                    background: #fef2f2 !important;
                    border: 1px solid #fecaca !important;
                    color: #991b1b !important;
                    font-size: 0.68rem !important;
                    font-weight: 800 !important;
                    letter-spacing: 1px !important;
                    text-transform: uppercase !important;
                }
                .seait-cert-banner {
                    position: relative !important;
                    z-index: 1 !important;
                    margin: 6px auto 4px !important;
                }
                .seait-cert-type-pill {
                    display: inline-flex !important;
                    align-items: center !important;
                    gap: 6px !important;
                    padding: 3px 14px !important;
                    border-radius: 999px !important;
                    font-size: 0.7rem !important;
                    font-weight: 800 !important;
                    letter-spacing: 1px !important;
                    text-transform: uppercase !important;
                    margin-bottom: 4px !important;
                }
                .seait-cert-main-heading {
                    font-size: 1.65rem !important;
                    font-weight: 900 !important;
                    letter-spacing: 1.5px !important;
                    text-transform: uppercase !important;
                    line-height: 1.15 !important;
                }
                .seait-cert-present-line {
                    font-size: 0.82rem !important;
                    font-style: italic !important;
                    color: #475569 !important;
                    margin: 4px 0 2px !important;
                }
                .seait-cert-recipient {
                    font-size: 1.7rem !important;
                    font-weight: 900 !important;
                    color: #0f172a !important;
                    border-bottom: 2.5px solid #d97706 !important;
                    display: inline-block !important;
                    padding: 0 24px 3px !important;
                    margin: 2px 0 4px !important;
                    letter-spacing: 0.5px !important;
                }
                .seait-cert-recipient-meta {
                    font-size: 0.78rem !important;
                    font-weight: 700 !important;
                    color: #334155 !important;
                    margin-bottom: 6px !important;
                }
                .seait-cert-citation {
                    position: relative !important;
                    z-index: 1 !important;
                    max-width: 82% !important;
                    margin: 4px auto !important;
                    font-size: 0.84rem !important;
                    line-height: 1.5 !important;
                    color: #1e293b !important;
                }
                .seait-cert-metrics-row {
                    position: relative !important;
                    z-index: 1 !important;
                    display: flex !important;
                    justify-content: center !important;
                    flex-wrap: nowrap !important;
                    gap: 16px !important;
                    margin: 6px auto !important;
                }
                .seait-cert-metric-box {
                    padding: 6px 16px !important;
                    border-radius: 8px !important;
                    background: #ffffff !important;
                    border: 1px solid #e2e8f0 !important;
                    min-width: 140px !important;
                }
                .seait-cert-metric-label {
                    font-size: 0.65rem !important;
                    font-weight: 700 !important;
                    text-transform: uppercase !important;
                    color: #64748b !important;
                }
                .seait-cert-metric-val {
                    font-size: 0.95rem !important;
                    font-weight: 900 !important;
                    color: #0f172a !important;
                    margin-top: 2px !important;
                }
                .seait-cert-signatories {
                    position: relative !important;
                    z-index: 1 !important;
                    display: grid !important;
                    grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
                    gap: 40px !important;
                    margin-top: 10px !important;
                    padding: 0 60px !important;
                }
                .seait-cert-sig-block {
                    display: flex !important;
                    flex-direction: column !important;
                    align-items: center !important;
                }
                .seait-cert-sig-name {
                    font-size: 0.9rem !important;
                    font-weight: 800 !important;
                    color: #0f172a !important;
                    border-bottom: 1.5px solid #334155 !important;
                    padding: 0 20px 3px !important;
                    min-width: 200px !important;
                }
                .seait-cert-sig-role {
                    font-size: 0.7rem !important;
                    font-weight: 600 !important;
                    color: #64748b !important;
                    margin-top: 3px !important;
                }
                .seait-cert-serial-bar {
                    position: relative !important;
                    z-index: 1 !important;
                    margin-top: 6px !important;
                    padding-top: 6px !important;
                    border-top: 1px dashed #cbd5e1 !important;
                    display: flex !important;
                    justify-content: space-between !important;
                    font-size: 0.68rem !important;
                    color: #64748b !important;
                    font-weight: 600 !important;
                }
            </style>
        </head>
        <body>
            ${sheet.outerHTML}
            <script>
                window.onload = function() {
                    setTimeout(function() {
                        window.focus();
                        window.print();
                    }, 350);
                };
            <\/script>
        </body>
        </html>
    `);
    win.document.close();
}

function downloadCurrentCertificateImage() {
    const cfg = window.currentSeaitCertConfig || {};
    const canvas = document.createElement('canvas');
    canvas.width = 1600;
    canvas.height = 1120;
    const ctx = canvas.getContext('2d');

    const isHourCert = cfg.type === 'hour_completion';
    const theme = isHourCert
        ? { badge: 'OFFICIAL SERVICE HOUR COMPLETION RECORD', heading: 'CERTIFICATE OF HOUR COMPLETION', color: '#991b1b' }
        : getActivityCertificateTheme(cfg.activity_type || 'outreach_program');

    // Cream parchment background
    ctx.fillStyle = '#fffdf9';
    ctx.fillRect(0, 0, canvas.width, canvas.height);

    // Outer crimson/theme border + inner gold border
    ctx.strokeStyle = theme.color || '#991b1b';
    ctx.lineWidth = 14;
    ctx.strokeRect(36, 36, canvas.width - 72, canvas.height - 72);

    ctx.strokeStyle = '#d97706';
    ctx.lineWidth = 4;
    ctx.strokeRect(58, 58, canvas.width - 116, canvas.height - 116);

    const finishRender = (logoImg) => {
        if (logoImg) {
            ctx.save();
            ctx.globalAlpha = 0.05;
            ctx.drawImage(logoImg, canvas.width / 2 - 220, canvas.height / 2 - 220, 440, 440);
            ctx.restore();
            ctx.drawImage(logoImg, canvas.width / 2 - 48, 86, 96, 96);
        }

        ctx.textAlign = 'center';
        ctx.fillStyle = '#991b1b';
        ctx.font = 'bold 20px Poppins, Arial, sans-serif';
        ctx.fillText('REPUBLIC OF THE PHILIPPINES • REPUBLIC ACT NO. 9163', canvas.width / 2, 214);

        ctx.fillStyle = '#0f172a';
        ctx.font = '900 34px Poppins, Arial, sans-serif';
        ctx.fillText('SOUTH EAST ASIAN INSTITUTE OF TECHNOLOGY, INC.', canvas.width / 2, 256);

        ctx.fillStyle = '#475569';
        ctx.font = '600 20px Poppins, Arial, sans-serif';
        ctx.fillText('National Highway, Brgy. Crossing Rubber, Tupi, South Cotabato • NSTP Office', canvas.width / 2, 288);

        // Badge pill text
        ctx.fillStyle = theme.color || '#991b1b';
        ctx.font = 'bold 21px Poppins, Arial, sans-serif';
        ctx.fillText((theme.badge || '').toUpperCase(), canvas.width / 2, 356);

        // Main Heading
        ctx.fillStyle = theme.color || '#7f1d1d';
        ctx.font = '900 50px Poppins, Georgia, serif';
        ctx.fillText((theme.heading || 'CERTIFICATE').toUpperCase(), canvas.width / 2, 418);

        ctx.fillStyle = '#475569';
        ctx.font = 'italic 24px Georgia, serif';
        ctx.fillText('This official certificate is proudly presented to', canvas.width / 2, 474);

        // Recipient Name
        const recipient = cfg.student_name || cfg.block_name || 'NSTP Participant';
        ctx.fillStyle = '#0f172a';
        ctx.font = '900 48px Poppins, Georgia, serif';
        ctx.fillText(recipient, canvas.width / 2, 542);

        // Gold underline under recipient
        ctx.strokeStyle = '#d97706';
        ctx.lineWidth = 3;
        ctx.beginPath();
        ctx.moveTo(canvas.width / 2 - 320, 560);
        ctx.lineTo(canvas.width / 2 + 320, 560);
        ctx.stroke();

        // Meta line
        ctx.fillStyle = '#334155';
        ctx.font = 'bold 22px Poppins, Arial, sans-serif';
        const metaLine = isHourCert
            ? `Student ID: ${cfg.student_id_number || 'N/A'}   •   Block: ${cfg.block_name || 'NSTP'} (${cfg.component || 'CWTS'})`
            : `${cfg.student_id_number ? 'Student ID: ' + cfg.student_id_number + '   •   ' : ''}Block: ${cfg.block_name || 'All Handled Blocks'}`;
        ctx.fillText(metaLine, canvas.width / 2, 602);

        // Citation lines
        ctx.fillStyle = '#1e293b';
        ctx.font = '500 24px Poppins, Arial, sans-serif';
        if (isHourCert) {
            const hrs = Number(cfg.service_hours || 0);
            const req = Number(cfg.required_hours || 54);
            ctx.fillText(`for satisfactorily rendering and logging a cumulative total of ${hrs} NSTP Service Hours`, canvas.width / 2, 670);
            ctx.fillText(`(out of the required ${req} hours) in fulfillment of the Civic Welfare, Literacy, and`, canvas.width / 2, 708);
            ctx.fillText(`Community Immersion mandate of the National Service Training Program (RA 9163).`, canvas.width / 2, 746);
        } else {
            const actTitle = cfg.activity_title || 'NSTP Community Activity';
            const actDate = cfg.activity_date || new Date().toLocaleDateString();
            const venue = cfg.venue || 'Tupi, South Cotabato';
            const hrs = Number(cfg.service_hours || 4);
            ctx.fillText(`for ${theme.verb || 'actively participating in'}`, canvas.width / 2, 666);
            ctx.font = 'bold 27px Poppins, Arial, sans-serif';
            ctx.fillStyle = theme.color || '#991b1b';
            ctx.fillText(`"${actTitle}"`, canvas.width / 2, 708);
            ctx.fillStyle = '#1e293b';
            ctx.font = '500 24px Poppins, Arial, sans-serif';
            ctx.fillText(`held on ${actDate} at ${venue} (+${hrs} Credited Service Hours).`, canvas.width / 2, 750);
        }

        // Signatories
        const sigY = 920;
        ctx.strokeStyle = '#334155';
        ctx.lineWidth = 2;
        ctx.beginPath();
        ctx.moveTo(240, sigY);
        ctx.lineTo(660, sigY);
        ctx.moveTo(940, sigY);
        ctx.lineTo(1360, sigY);
        ctx.stroke();

        ctx.fillStyle = '#0f172a';
        ctx.font = 'bold 24px Poppins, Arial, sans-serif';
        ctx.fillText(cfg.instructor_name || 'Assigned NSTP Instructor', 450, sigY - 12);
        ctx.fillText(cfg.coordinator_name || 'NSTP Office Administrator', 1150, sigY - 12);

        ctx.fillStyle = '#64748b';
        ctx.font = '600 19px Poppins, Arial, sans-serif';
        ctx.fillText('NSTP Instructor / Facilitator', 450, sigY + 30);
        ctx.fillText('NSTP Coordinator / Director', 1150, sigY + 30);

        // Serial footer
        const serialNo = cfg.serial_no || (isHourCert ? `SEAIT-NSTP-HC-${new Date().getFullYear()}` : `SEAIT-NSTP-CA-${new Date().getFullYear()}`);
        ctx.fillStyle = '#64748b';
        ctx.font = '600 18px Poppins, Arial, sans-serif';
        ctx.fillText(`Certificate No.: ${serialNo}   •   Verified by SEAIT ACT – NSTP Portal`, canvas.width / 2, 1025);

        const link = document.createElement('a');
        const slug = (cfg.type === 'hour_completion' ? 'Hour-Completion' : (cfg.activity_title || 'Community-Activity'))
            .replace(/[^a-zA-Z0-9_-]+/g, '-').replace(/^-|-$/g, '');
        link.download = `SEAIT-NSTP-Certificate-${slug}.png`;
        link.href = canvas.toDataURL('image/png');
        document.body.appendChild(link);
        link.click();
        link.remove();
        if (typeof showToast === 'function') {
            showToast('Certificate downloaded successfully!', 'success');
        }
    };

    const img = new Image();
    img.crossOrigin = 'anonymous';
    img.onload = () => finishRender(img);
    img.onerror = () => finishRender(null);
    img.src = `${window.SEAIT_BASE_URL || ''}/assets/images/seait_logo.png`;
}
</script>
