<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
checkAuth(['volunteer']);

$v_id = $_SESSION['user_id'];
$dept_id = $_SESSION['dept_id'];

// Stats
if ($dept_id == 1) {
    $myForms = $pdo->prepare("SELECT COUNT(*) FROM forms WHERE volunteer_id = ?");
    $myForms->execute([$v_id]);
    $fCount = $myForms->fetchColumn();

    $approvedForms = $pdo->prepare("SELECT COUNT(*) FROM forms WHERE volunteer_id = ? AND status = 'approved'");
    $approvedForms->execute([$v_id]);
    $appFCount = $approvedForms->fetchColumn();

    $rejectedForms = $pdo->prepare("SELECT COUNT(*) FROM forms WHERE volunteer_id = ? AND status = 'rejected'");
    $rejectedForms->execute([$v_id]);
    $rejFCount = $rejectedForms->fetchColumn();
} else {
    $myDist = $pdo->prepare("SELECT COUNT(*) FROM distribution_records WHERE volunteer_id = ?");
    $myDist->execute([$v_id]);
    $distCount = $myDist->fetchColumn();

    $myQty = $pdo->prepare("SELECT SUM(quantity) FROM distribution_records WHERE volunteer_id = ?");
    $myQty->execute([$v_id]);
    $qtyCount = $myQty->fetchColumn() ?: 0;
}

// Check if card downloading is allowed globally
$allow_download = false;
if ($dept_id == 1) {
    $setting = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'attendance_card_toggle'");
    $val = $setting->fetchColumn();
    $allow_download = $val == '1';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Volunteer Dashboard | Inam-Vitran</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include '../includes/volunteer_sidebar.php'; ?>

        <div class="main-content">
            <header>
                <h1>Welcome, <?php echo h($_SESSION['full_name']); ?></h1>
            </header>

            <div class="stats-grid">
                <?php if ($dept_id == 1): ?>
                <div class="stat-card">
                    <h3>My Submissions</h3>
                    <div class="value"><?php echo $fCount; ?></div>
                    <div style="margin-top: 10px; display: flex; gap: 10px; font-size: 0.8rem; font-weight: 600;">
                        <span style="color: var(--success);"><?php echo $appFCount; ?> Approved</span>
                        <span style="color: var(--danger);"><?php echo $rejFCount; ?> Rejected</span>
                    </div>
                </div>
                <?php else: ?>
                <div class="stat-card">
                    <h3>My Distributions</h3>
                    <div class="value"><?php echo $distCount; ?></div>
                    <div style="margin-top: 10px; font-size: 0.8rem; font-weight: 600; color: var(--success);">
                        <span>Total Items Distributed: <?php echo $qtyCount; ?></span>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 24px; margin-top: 40px;">
                <?php if ($dept_id == 1): ?>
                <div class="stat-card" style="text-align: center; padding: 40px;">
                    <i class="fas fa-file-signature" style="font-size: 3rem; color: var(--primary); margin-bottom: 20px;"></i>
                    <h3>Fill New Form</h3>
                    <p style="margin: 15px 0; color: var(--secondary);">Register a new applicant in the system.</p>
                    <a href="fill_form.php" class="btn btn-primary">Start Now</a>
                </div>

                <div class="stat-card" style="text-align: center; padding: 40px;">
                    <i class="fas fa-list-alt" style="font-size: 3rem; color: var(--secondary); margin-bottom: 20px;"></i>
                    <h3>View History</h3>
                    <p style="margin: 15px 0; color: var(--secondary);">Review your previously submitted data.</p>
                    <a href="view_forms.php" class="btn" style="background: #e2e8f0;">View List</a>
                </div>
                <?php else: ?>
                <div class="stat-card" style="text-align: center; padding: 40px;">
                    <i class="fas fa-truck-loading" style="font-size: 3rem; color: var(--primary); margin-bottom: 20px;"></i>
                    <h3>Record Distribution</h3>
                    <p style="margin: 15px 0; color: var(--secondary);">Log a physical item distribution to a receiver.</p>
                    <a href="record_distribution.php" class="btn btn-primary">Start Now</a>
                </div>

                <div class="stat-card" style="text-align: center; padding: 40px;">
                    <i class="fas fa-list-alt" style="font-size: 3rem; color: var(--secondary); margin-bottom: 20px;"></i>
                    <h3>View History</h3>
                    <p style="margin: 15px 0; color: var(--secondary);">Review all physical items you have distributed.</p>
                    <a href="view_distribution.php" class="btn" style="background: #e2e8f0;">View List</a>
                </div>
                <?php endif; ?>
            </div>

            <?php if ($dept_id == 1 && $allow_download): ?>
            <!-- Global Attendance Cards Section -->
            <div class="table-container" style="margin-top: 40px; padding: 2rem;">
                <h2 style="font-family: 'Outfit'; margin-bottom: 1.5rem;">My Global Attendance Cards</h2>
                <div id="cardsContainer" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 1.5rem;">
                    <!-- Cards will be loaded here -->
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($dept_id == 1 && $allow_download): ?>
    <script>
        // Load global attendance cards
        async function loadAttendanceCards() {
            try {
                const res = await fetch('../api/global_attendance.php?action=list');
                const data = await res.json();
                if (data.success) {
                    const container = document.getElementById('cardsContainer');
                    if (data.cards.length === 0) {
                        container.innerHTML = '<p style="color: #64748b; grid-column: 1/-1; text-align: center;">No attendance cards generated for you yet.</p>';
                        return;
                    }

                    container.innerHTML = data.cards.map(card => `
                        <div class="stat-card" style="padding: 1.5rem; border-top: 4px solid var(--primary);">
                            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 1rem;">
                                <div style="width: 40px; height: 40px; background: linear-gradient(135deg, var(--primary), var(--accent)); border-radius: 8px; display: flex; align-items: center; justify-content: center; color: white;">
                                    <i class="fas fa-id-card"></i>
                                </div>
                                <div>
                                    <h3 style="margin: 0; font-family: 'Outfit'; font-weight: 700;">${card.child_name}</h3>
                                    <span style="font-size: 0.8rem; color: var(--primary); font-weight: 600;">Attendance Card</span>
                                </div>
                            </div>
                            <div style="font-size: 0.9rem; line-height: 1.8;">
                                <div><strong>Mother:</strong> ${card.mother_name}</div>
                                <div><strong>Father:</strong> ${card.father_name}</div>
                                ${card.child_smvs_id ? `<div><strong>Child SMVS ID:</strong> ${card.child_smvs_id}</div>` : ''}
                                ${card.mother_smvs_id ? `<div><strong>Mother SMVS ID:</strong> ${card.mother_smvs_id}</div>` : ''}
                                ${card.father_smvs_id ? `<div><strong>Father SMVS ID:</strong> ${card.father_smvs_id}</div>` : ''}
                                <div><strong>Mandal:</strong> ${card.mandal_name}</div>
                                <div><strong>Created:</strong> ${new Date(card.created_at).toLocaleDateString()}</div>
                            </div>
                            <div style="margin-top: 15px; text-align: center;">
                                <button onclick="downloadVolunteerCard('${card.id}', '${escapeQuote(card.child_name)}', '${escapeQuote(card.mother_name)}', '${escapeQuote(card.father_name)}', '${escapeQuote(card.child_smvs_id)}', '${escapeQuote(card.mother_smvs_id)}', '${escapeQuote(card.father_smvs_id)}', '${escapeQuote(card.mandal_name)}')" class="btn" style="background: var(--primary); color: white; border: none; padding: 10px 20px; border-radius: 8px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;">
                                    <i class="fas fa-download"></i> Download Card
                                </button>
                            </div>
                        </div>
                    `).join('');
            }
        } catch (e) {
            console.error('Failed to load attendance cards:', e);
        }
    }

    function escapeQuote(str) {
        return (str || '').replace(/'/g, "\\'").replace(/"/g, '&quot;');
    }

    // Load cards on page load
    document.addEventListener('DOMContentLoaded', loadAttendanceCards);

    async function downloadVolunteerCard(id, childName, motherName, fatherName, childId, motherId, fatherId, mandalName) {
        const addSpaces = (str) => {
            return (str || '').toString().replace(/([a-z])([A-Z])/g, '$1 $2');
        };

        // Create temporary container
        const container = document.createElement('div');
        container.style.position = 'absolute';
        container.style.left = '-9999px';
        container.style.top = '-9999px';
        
        container.innerHTML = `
            <div id="tempCard_${id}" style="width: 600px; height: 850px; background-image: url('../assets/attendance.webp'); background-size: 100% 100%; position: relative;">
                <div style="position: absolute; top: 35.2%; left: 33%; width: 250px; height: 30px; display: flex; align-items: center; justify-content: flex-start; text-align: left; font-weight: 700; color: #000; font-size: 15px; font-family: Arial, sans-serif; white-space: normal; word-spacing: normal; letter-spacing: normal; z-index: 10;">${addSpaces(childName)}</div>
                
                <div style="position: absolute; top: 51.7%; left: 33%; width: 250px; height: 30px; display: flex; align-items: center; justify-content: flex-start; text-align: left; font-weight: 700; color: #000; font-size: 15px; font-family: Arial, sans-serif; white-space: normal; word-spacing: normal; letter-spacing: normal; z-index: 10;">${addSpaces(motherName)}</div>
                
                <div style="position: absolute; top: 67.7%; left: 33%; width: 250px; height: 30px; display: flex; align-items: center; justify-content: flex-start; text-align: left; font-weight: 700; color: #000; font-size: 15px; font-family: Arial, sans-serif; white-space: normal; word-spacing: normal; letter-spacing: normal; z-index: 10;">${addSpaces(fatherName)}</div>
                
                <div style="position: absolute; top: 35.2%; left: 71%; width: 150px; height: 30px; display: flex; align-items: center; justify-content: flex-start; text-align: left; font-weight: 700; color: #c21a1a; font-size: 15px; font-family: Arial, sans-serif; white-space: normal; word-spacing: normal; letter-spacing: normal; z-index: 10;">${childId || ''}</div>
                
                <div style="position: absolute; top: 51.7%; left: 71%; width: 150px; height: 30px; display: flex; align-items: center; justify-content: flex-start; text-align: left; font-weight: 700; color: #c21a1a; font-size: 15px; font-family: Arial, sans-serif; white-space: normal; word-spacing: normal; letter-spacing: normal; z-index: 10;">${motherId || ''}</div>
                
                <div style="position: absolute; top: 67.7%; left: 71%; width: 150px; height: 30px; display: flex; align-items: center; justify-content: flex-start; text-align: left; font-weight: 700; color: #c21a1a; font-size: 15px; font-family: Arial, sans-serif; white-space: normal; word-spacing: normal; letter-spacing: normal; z-index: 10;">${fatherId || ''}</div>

                <div style="position: absolute; top: 87.5%; left: 10%; width: 80%; height: 60px; display: flex; align-items: center; justify-content: center; font-weight: 700; color: #000; font-size: 18px; font-family: Arial, sans-serif; white-space: normal; word-spacing: normal; letter-spacing: normal; z-index: 10;">${mandalName}</div>
            </div>
        `;
        document.body.appendChild(container);

        try {
            const cardEl = document.getElementById('tempCard_' + id);
            const canvas = await html2canvas(cardEl, { scale: 2, useCORS: true, backgroundColor: null });
            const dataUrl = canvas.toDataURL('image/jpeg', 0.95);
            
            const link = document.createElement('a');
            link.download = \`Card_\${childName.replace(/\\s+/g, '_')}.jpg\`;
            link.href = dataUrl;
            link.click();
        } catch (e) {
            console.error(e);
            alert('Failed to generate image.');
        } finally {
            document.body.removeChild(container);
        }
    }
    </script>
    <script src="https://html2canvas.hertzen.com/dist/html2canvas.min.js"></script>

    <?php endif; ?>
</body>
</html>
