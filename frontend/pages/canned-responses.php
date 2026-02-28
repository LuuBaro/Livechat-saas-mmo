<?php
require_once '../config/database.php';
requireAuth();

$user = Auth::getCurrentUser();
$db = Database::getInstance();

// Get user's project
$project = $db->fetch("
    SELECT p.* 
    FROM projects p
    JOIN project_agents pa ON p.id = pa.project_id
    WHERE pa.agent_id = :agent_id
    LIMIT 1
", [':agent_id' => $user['id']]);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $db->query("
            INSERT INTO canned_responses (project_id, shortcut, title, content, category, created_by)
            VALUES (:project_id, :shortcut, :title, :content, :category, :created_by)
        ", [
            ':project_id' => $project['id'],
            ':shortcut' => $_POST['shortcut'],
            ':title' => $_POST['title'],
            ':content' => $_POST['content'],
            ':category' => $_POST['category'] ?? 'General',
            ':created_by' => $user['id']
        ]);
        header('Location: canned-responses.php?success=1');
        exit;
    }
}

// Get all canned responses
$responses = $db->fetchAll("
    SELECT * FROM canned_responses
    WHERE project_id = :project_id AND is_active = true
    ORDER BY category, title
", [':project_id' => $project['id']]);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Mẫu trả lời nhanh - Agent Console</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined&display=swap" rel="stylesheet"/>
    <style>
        body { font-family: 'Manrope', sans-serif; }
        .material-symbols-outlined { vertical-align: middle; }
    </style>
</head>
<body class="bg-[#f8fafc]">
<header class="flex h-16 items-center justify-between border-b border-[#e5e7eb] bg-white px-6">
    <div class="flex items-center gap-8">
        <h2 class="text-lg font-bold">Agent Console</h2>
        <nav class="flex items-center gap-6">
            <a class="text-sm font-medium text-[#617589]" href="dashboard.php">Hội thoại</a>
            <a class="text-sm font-semibold text-primary" href="canned-responses.php">Mẫu trả lời</a>
            <a class="text-sm font-medium text-[#617589]" href="settings.php">Cài đặt</a>
        </nav>
    </div>
</header>

<main class="max-w-5xl mx-auto px-6 py-8">
    <div class="flex gap-8">
        <aside class="w-64">
            <h1 class="text-2xl font-extrabold mb-6">Cài đặt</h1>
            <nav class="space-y-1">
                <a class="flex items-center gap-3 px-4 py-2.5 text-[#617589] hover:bg-[#f0f2f4] rounded-xl" href="settings.php">
                    <span class="material-symbols-outlined">person</span>
                    <span>Tài khoản</span>
                </a>
                <a class="flex items-center gap-3 px-4 py-2.5 bg-primary/10 text-primary font-bold rounded-xl" href="canned-responses.php">
                    <span class="material-symbols-outlined">bolt</span>
                    <span>Mẫu trả lời nhanh</span>
                </a>
            </nav>
        </aside>

        <div class="flex-1 space-y-6">
            <!-- Header with Add Button -->
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-2xl font-bold">Mẫu trả lời nhanh</h2>
                    <p class="text-sm text-[#617589]">Tạo và quản lý các câu trả lời soạn sẵn để phản hồi khách hàng nhanh hơn.</p>
                </div>
                <button onclick="showAddModal()" class="flex items-center gap-2 px-4 py-2 bg-primary text-white rounded-lg font-bold">
                    <span class="material-symbols-outlined">add</span>
                    Thêm mẫu mới
                </button>
            </div>

            <!-- Search -->
            <div class="relative">
                <span class="material-symbols-outlined absolute left-3 top-3 text-[#617589]">search</span>
                <input id="search-input" class="w-full pl-10 pr-4 py-3 bg-white border border-[#e5e7eb] rounded-lg focus:ring-2 focus:ring-primary" placeholder="Tìm kiếm theo phím tắt hoặc nội dung..." type="text"/>
            </div>

            <!-- Response List -->
            <div class="bg-white rounded-2xl border border-[#e5e7eb] shadow-sm overflow-hidden">
                <div class="p-4 border-b border-[#e5e7eb] bg-[#f8fafc]">
                    <div class="grid grid-cols-12 gap-4 text-sm font-bold text-[#617589] uppercase">
                        <div class="col-span-2">Phím tắt</div>
                        <div class="col-span-3">Nội dung phản hồi</div>
                        <div class="col-span-2">Phân loại</div>
                        <div class="col-span-3">Thao tác</div>
                    </div>
                </div>
                
                <div id="response-list">
                    <?php if (empty($responses)): ?>
                    <div class="p-8 text-center text-[#617589]">
                        <span class="material-symbols-outlined text-5xl opacity-50">chat_bubble</span>
                        <p class="mt-4">Chưa có mẫu trả lời nào</p>
                        <p class="text-sm">Nhấn "Thêm mẫu mới" để tạo câu trả lời nhanh</p>
                    </div>
                    <?php else: ?>
                    <?php foreach ($responses as $response): ?>
                    <div class="grid grid-cols-12 gap-4 p-4 border-b border-[#e5e7eb] hover:bg-[#f8fafc]">
                        <div class="col-span-2">
                            <span class="px-2 py-1 bg-blue-100 text-blue-700 text-xs font-mono rounded"><?php echo htmlspecialchars($response['shortcut']); ?></span>
                        </div>
                        <div class="col-span-3">
                            <p class="font-bold text-sm mb-1"><?php echo htmlspecialchars($response['title']); ?></p>
                            <p class="text-xs text-[#617589] line-clamp-2"><?php echo htmlspecialchars($response['content']); ?></p>
                        </div>
                        <div class="col-span-2">
                            <span class="px-2 py-1 bg-purple-100 text-purple-700 text-xs rounded"><?php echo htmlspecialchars($response['category'] ?? 'General'); ?></span>
                        </div>
                        <div class="col-span-3 flex items-center gap-2">
                            <button class="p-2 hover:bg-blue-50 rounded" title="Sửa">
                                <span class="material-symbols-outlined text-blue-600">edit</span>
                            </button>
                            <button class="p-2 hover:bg-red-50 rounded" title="Xóa">
                                <span class="material-symbols-outlined text-red-600">delete</span>
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Stats -->
            <div class="grid grid-cols-4 gap-4">
                <div class="bg-white p-4 rounded-lg border border-[#e5e7eb]">
                    <p class="text-xs text-[#617589] font-bold uppercase">Tổng số mẫu</p>
                    <p class="text-2xl font-bold mt-1"><?php echo count($responses); ?></p>
                </div>
                <div class="bg-white p-4 rounded-lg border border-[#e5e7eb]">
                    <p class="text-xs text-[#617589] font-bold uppercase">Chào hỏi</p>
                    <p class="text-2xl font-bold mt-1"><?php echo count(array_filter($responses, fn($r) => $r['category'] === 'Greeting')); ?></p>
                </div>
                <div class="bg-white p-4 rounded-lg border border-[#e5e7eb]">
                    <p class="text-xs text-[#617589] font-bold uppercase">Tư vấn</p>
                    <p class="text-2xl font-bold mt-1"><?php echo count(array_filter($responses, fn($r) => $r['category'] === 'Sales')); ?></p>
                </div>
                <div class="bg-white p-4 rounded-lg border border-[#e5e7eb]">
                    <p class="text-xs text-[#617589] font-bold uppercase">Hỗ trợ kỹ thuật</p>
                    <p class="text-2xl font-bold mt-1"><?php echo count(array_filter($responses, fn($r) => $r['category'] === 'Support')); ?></p>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Add Modal -->
<div id="add-modal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50">
    <div class="bg-white rounded-2xl shadow-xl max-w-2xl w-full mx-4">
        <div class="p-6 border-b border-[#e5e7eb]">
            <h3 class="text-xl font-bold">Thêm mẫu trả lời mới</h3>
        </div>
        <form method="POST" class="p-6 space-y-4">
            <input type="hidden" name="action" value="create"/>
            
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="text-sm font-bold mb-2 block">Phím tắt <span class="text-red-500">*</span></label>
                    <input name="shortcut" class="w-full px-4 py-2.5 bg-[#f0f2f4] border-none rounded-xl focus:ring-2 focus:ring-primary" placeholder="/hi" required/>
                    <p class="text-xs text-[#617589] mt-1">VD: /hi, /price, /bye</p>
                </div>
                <div>
                    <label class="text-sm font-bold mb-2 block">Phân loại</label>
                    <select name="category" class="w-full px-4 py-2.5 bg-[#f0f2f4] border-none rounded-xl focus:ring-2 focus:ring-primary">
                        <option value="Greeting">Chào hỏi</option>
                        <option value="Sales">Tư vấn</option>
                        <option value="Support">Hỗ trợ kỹ thuật</option>
                        <option value="General">Chung</option>
                    </select>
                </div>
            </div>
            
            <div>
                <label class="text-sm font-bold mb-2 block">Tiêu đề <span class="text-red-500">*</span></label>
                <input name="title" class="w-full px-4 py-2.5 bg-[#f0f2f4] border-none rounded-xl focus:ring-2 focus:ring-primary" placeholder="Chào mừng khách hàng" required/>
            </div>
            
            <div>
                <label class="text-sm font-bold mb-2 block">Nội dung <span class="text-red-500">*</span></label>
                <textarea name="content" rows="5" class="w-full px-4 py-2.5 bg-[#f0f2f4] border-none rounded-xl focus:ring-2 focus:ring-primary resize-none" placeholder="Nhập nội dung câu trả lời..." required></textarea>
            </div>
            
            <div class="flex items-center justify-end gap-3 pt-4">
                <button type="button" onclick="hideAddModal()" class="px-6 py-2.5 text-sm font-bold text-[#617589] hover:bg-[#f0f2f4] rounded-xl">Hủy</button>
                <button type="submit" class="px-8 py-2.5 bg-primary text-white text-sm font-bold rounded-xl">Tạo mẫu</button>
            </div>
        </form>
    </div>
</div>

<script>
function showAddModal() {
    document.getElementById('add-modal').classList.remove('hidden');
}

function hideAddModal() {
    document.getElementById('add-modal').classList.add('hidden');
}

// Search functionality
document.getElementById('search-input').addEventListener('input', function(e) {
    const search = e.target.value.toLowerCase();
    const rows = document.querySelectorAll('#response-list > div');
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(search) ? '' : 'none';
    });
});
</script>
</body>
</html>
