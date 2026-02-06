<?php
// --- 1. ส่วนของ BACKEND (PHP) ---
$host = "localhost";
$user = "root";
$pass = "";
$db   = "easy_share_db";

$conn = new mysqli($host, $user, $pass, $db);

// ตรวจสอบการเชื่อมต่อ
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// เช็คว่ามีการส่ง Request แบบ JSON มาหรือไม่ (จาก Vue.js)
$input = json_decode(file_get_contents("php://input"), true);

// กรณีเพิ่มข้อมูล (POST)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($input['action']) && $input['action'] == 'add') {
    $resource = $conn->real_escape_string($input['resource']);
    $name = $conn->real_escape_string($input['name']);
    $time = $conn->real_escape_string($input['time']);

    $sql = "INSERT INTO bookings (resource_name, user_name, booking_time) VALUES ('$resource', '$name', '$time')";
    if ($conn->query($sql)) {
        echo json_encode(["status" => "success"]);
    }
    exit; // จบการทำงานของ PHP เพื่อไม่ให้พ่น HTML ออกไปปนกับ JSON
}

// กรณีดึงข้อมูล (GET API)
if (isset($_GET['action']) && $_GET['action'] == 'fetch') {
    $result = $conn->query("SELECT id, resource_name as resource, user_name as name, booking_time as time FROM bookings ORDER BY id DESC");
    $data = $result->fetch_all(MYSQLI_ASSOC);
    echo json_encode($data);
    exit;
}

// กรณีลบข้อมูล (DELETE)
if (isset($_GET['action']) && $_GET['action'] == 'delete') {
    $id = (int)$_GET['id'];
    $conn->query("DELETE FROM bookings WHERE id = $id");
    echo json_encode(["status" => "deleted"]);
    exit;
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Easy Share Booking</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Kanit', sans-serif; background-color: #f3f4f6; }
    </style>
</head>
<body>
    <div id="app" class="container mx-auto p-4 max-w-4xl">
        <header class="text-center my-8">
            <h1 class="text-4xl font-bold text-blue-600">Easy Share Booking</h1>
            <p class="text-gray-600">จองห้องประชุมและอุปกรณ์ได้ง่ายๆ ในที่เดียว (All-in-One)</p>
        </header>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-white p-6 rounded-xl shadow-md border-t-4 border-blue-500">
                <h2 class="text-xl font-semibold mb-4">✨ ลงชื่อจอง</h2>
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm">เลือกอุปกรณ์/ห้อง</label>
                        <select v-model="newBooking.resource" class="w-full border p-2 rounded">
                            <option v-for="item in resources" :key="item" :value="item">{{ item }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm">ชื่อผู้จอง</label>
                        <input v-model="newBooking.name" type="text" placeholder="ระบุชื่อของคุณ" class="w-full border p-2 rounded">
                    </div>
                    <div>
                        <label class="block text-sm">ช่วงเวลา (เช่น 13:00 - 14:00)</label>
                        <input v-model="newBooking.time" type="text" placeholder="ระบุเวลา" class="w-full border p-2 rounded">
                    </div>
                    <button @click="addBooking" class="w-full bg-blue-600 text-white py-2 rounded-lg hover:bg-blue-700 transition">
                        ยืนยันการจอง
                    </button>
                </div>
            </div>

            <div class="md:col-span-2 bg-white p-6 rounded-xl shadow-md">
                <h2 class="text-xl font-semibold mb-4">📅 รายการจองวันนี้</h2>
                <div v-if="bookings.length === 0" class="text-center py-10 text-gray-400">
                    ยังไม่มีการจองในขณะนี้
                </div>
                <div class="space-y-3">
                    <div v-for="(b, index) in bookings" :key="b.id" 
                         class="flex justify-between items-center p-4 bg-gray-50 rounded-lg border-l-4 border-green-500">
                        <div>
                            <span class="font-bold text-blue-600">[{{ b.resource }}]</span>
                            <span class="ml-2 font-medium">{{ b.name }}</span>
                            <p class="text-sm text-gray-500">⏰ เวลา: {{ b.time }}</p>
                        </div>
                        <button @click="deleteBooking(b.id, index)" class="text-red-400 hover:text-red-600">
                            ยกเลิก
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const { createApp } = Vue
        createApp({
            data() {
                return {
                    resources: ['ห้องประชุม A', 'ห้องประชุม B', 'Projector', 'PlayStation 5', 'ห้องซักผ้า'],
                    bookings: [],
                    newBooking: { resource: 'ห้องประชุม A', name: '', time: '' }
                }
            },
            mounted() {
                this.fetchData();
            },
            methods: {
                fetchData() {
                    fetch('?action=fetch')
                        .then(res => res.json())
                        .then(data => { this.bookings = data; });
                },
                addBooking() {
                    if (this.newBooking.name && this.newBooking.time) {
                        fetch('', { // ส่งกลับมาที่ไฟล์เดิม
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ ...this.newBooking, action: 'add' })
                        })
                        .then(res => res.json())
                        .then(data => {
                            if (data.status === 'success') {
                                this.fetchData();
                                this.newBooking.name = '';
                                this.newBooking.time = '';
                            }
                        });
                    } else {
                        alert('กรุณากรอกข้อมูลให้ครบถ้วน');
                    }
                },
                deleteBooking(id, index) {
                    if (confirm('ยืนยันการลบ?')) {
                        fetch(`?action=delete&id=${id}`)
                        .then(res => res.json())
                        .then(() => { this.bookings.splice(index, 1); });
                    }
                }
            }
        }).mount('#app')
    </script>
</body>
</html>