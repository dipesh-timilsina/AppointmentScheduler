<?php
include('connectiondb.php'); 
$doctors = [];
$sql = "SELECT doctor_id, doctor_name, is_disabled FROM doctors_info WHERE is_disabled = 0"; 
$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $doctors[] = $row;
    }
} else {
    $doctors[] = ['doctor_id' => '', 'doctor_name' => 'No doctors available', 'is_disabled' => 1];
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Appointment - MyAppointment</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="stylesheet" href="../assets/myappointment-responsive.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .dropdown { position: relative; display: inline-block; }
        .dropdown-content {
            display: none;
            position: absolute;
            background-color: #0b1730;
            min-width: 160px;
            box-shadow: 0px 8px 16px 0px rgba(0,0,0,0.2);
            z-index: 1;
            right: 0;
        }
        .dropdown-content a {
            color: white;
            padding: 12px 16px;
            text-decoration: none;
            display: block;
        }
        .dropdown-content a:hover { background-color: #1d4ed8; }
        .show { display: block !important; }
        .payment-method { display: none; }
        .payment-option { transition: all 0.3s ease; }
        .payment-option:hover { transform: scale(1.02); }
        .payment-option.selected {
            border-color: #0b1730;
            background-color: #f0fdfa;
        }
        .hidden-radio {
            position: absolute;
            opacity: 0;
            width: 0;
            height: 0;
        }
        .error-border {
            border-color: #ef4444 !important;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        .modal-content {
            background-color: #fff;
            margin: 15% auto;
            padding: 20px;
            border-radius: 8px;
            width: 90%;
            max-width: 400px;
            text-align: center;
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        .modal-content p {
            color: #ef4444;
            font-size: 1.1rem;
            margin-bottom: 20px;
        }
        .modal-content button {
            background-color: #0b1730;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        .modal-content button:hover {
            background-color: #1d4ed8;
        }
    
        @media (max-width: 767px) {
            nav { flex-wrap: wrap; gap: 12px; }
            nav > div:last-child { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
            #available_times { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; }
            .payment-option { min-width: 0; }
            main, form, .max-w-2xl { min-width: 0; max-width: 100%; }
        }
        @media (max-width: 420px) {
            #available_times { grid-template-columns: 1fr !important; }
            nav { padding: 12px !important; }
            nav > div:last-child a { margin-right: 0 !important; }
        }
    </style>
</head>
<body class="flex justify-center items-center min-h-screen bg-gradient-to-br from-slate-100 to-white">
    <div id="errorModal" class="modal">
        <div class="modal-content">
            <p id="modalMessage">Please complete all required fields correctly.</p>
            <button onclick="closeModal()">OK</button>
        </div>
    </div>

    <div class="bg-white p-10 rounded-2xl shadow-xl w-full max-w-lg mt-20">
        <div class="stagezero-credit"><img src="../assets/stagezero-logo.webp" width="480" height="320" alt="StageZero Technologies Pvt. Ltd. logo"><span class="stagezero-credit__text"><small>QA collaboration</small><strong>StageZero Technologies</strong></span></div>

        <h2 class="text-3xl font-extrabold text-blue-600 mb-6 text-center">Book Your Appointment</h2>

        <form id="appointmentForm" action="book_appointments.php" method="post" class="space-y-5" novalidate>

            <div class="flex flex-col">
                <label for="doctor" class="text-gray-700 font-semibold mb-1">Select Doctor</label>
                <select id="doctor" name="doctor" required
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                    onchange="resetSelection(); showAvailableTimeSlots(); validateField(this, 'doctorError');">
                    <option value="" disabled selected>Select your doctor</option>
                    <?php
                    foreach ($doctors as $doctor) {
                        $disabled_attr = $doctor['is_disabled'] ? 'disabled' : '';
                        $class_attr = $doctor['is_disabled'] ? 'text-gray-400' : '';
                        echo '<option value="' . htmlspecialchars($doctor['doctor_name']) . '" ' . $disabled_attr . ' class="' . $class_attr . '">' . htmlspecialchars($doctor['doctor_name']) . '</option>';
                    }
                    ?>
                </select>
                <p id="doctorError" class="text-red-500 text-sm mt-1 hidden">Please select a valid doctor.</p>
            </div>

            <div class="flex flex-col">
                <label for="procedure" class="text-gray-700 font-semibold mb-1">Select Procedure</label>
                <select id="procedure" name="procedure" required
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                    onchange="validateField(this, 'procedureError');">
                    <option value="" disabled selected>Select a procedure</option>
                    <option value="Chemical Peel">Chemical Peel</option>
                    <option value="Laser Hair Removal">Laser Hair Removal</option>
                    <option value="Botox">Botox</option>
                    <option value="Fillers">Fillers</option>
                    <option value="Microneedling">Microneedling</option>
                    <option value="Hydrafacial">Hydrafacial</option>
                    <option value="Acne Treatment">Acne Treatment</option>
                    <option value="Skin Brightening">Skin Brightening</option>
                    <option value="PRP Treatment">PRP Treatment</option>
                    <option value="Tattoo Removal">Tattoo Removal</option>
                </select>
                <p id="procedureError" class="text-red-500 text-sm mt-1 hidden">Please select a valid procedure.</p>
            </div>

            <div class="flex flex-col">
                <label for="appointment_date" class="text-gray-700 font-semibold mb-1">Appointment Date</label>
                <input type="text" id="appointment_date" name="appointment_date" required
                    placeholder="Select a date"
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                    onblur="validateField(this, 'dateError');">
                <p id="dateError" class="text-red-500 text-sm mt-1 hidden">Please select a valid date.</p>
            </div>

            <div id="available_times" class="grid grid-cols-4 gap-3 mt-4 bg-blue-50 p-4 rounded-lg shadow-inner hidden"></div>
            <p id="timeError" class="text-red-500 text-sm mt-1 hidden">Please select a time slot.</p>

            <input type="hidden" id="selected_time" name="selected_time">

            <div id="paymentSection" class="hidden">
                <h3 class="text-xl font-semibold text-gray-700 mb-3">Payment Method</h3>
                <div class="grid grid-cols-2 gap-4">
                    <div class="payment-option border rounded-lg p-4 cursor-pointer relative">
                        <input type="radio" id="esewaRadio" name="payment_method" value="esewa" class="hidden-radio" required>
                        <div class="flex items-center" onclick="selectPayment('esewa'); validatePayment();">
                            <img src="https://esewa.com.np/common/images/esewa_logo.png" alt="Esewa" class="h-8">
                        </div>
                        <p class="text-sm text-gray-600 mt-2">Pay with Esewa</p>
                    </div>
                    <div class="payment-option border rounded-lg p-4 cursor-pointer relative">
                        <input type="radio" id="cashRadio" name="payment_method" value="cash" class="hidden-radio" required>
                        <div class="flex items-center" onclick="selectPayment('cash'); validatePayment();">
                            <i class="fas fa-money-bill-wave text-2xl text-green-600 mr-2"></i>
                            <span class="font-medium">Cash</span>
                        </div>
                        <p class="text-sm text-gray-600 mt-2">Pay at the clinic</p>
                    </div>
                </div>
                <p id="paymentError" class="text-red-500 text-sm mt-1 hidden">Please select a payment method.</p>
            </div>

            <button type="submit" id="submitBtn" class="w-full bg-blue-600 text-white py-3 rounded-lg font-semibold hover:bg-blue-700 transition">
                Book Appointment
            </button>
        </form>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            flatpickr("#appointment_date", {
                dateFormat: "Y-m-d",
                minDate: "today",
                maxDate: new Date().fp_incr(60),
                disable: [date => date.getDay() === 6],
                onChange: function(selectedDates, dateStr) {
                    if (dateStr) {
                        showAvailableTimeSlots();
                        validateField(document.getElementById("appointment_date"), "dateError");
                    }
                }
            });
        });

        function validateField(element, errorId) {
            const errorElement = document.getElementById(errorId);
            if (!element.value || element.value === "") {
                element.classList.add("error-border");
                errorElement.classList.remove("hidden");
                return false;
            } else {
                element.classList.remove("error-border");
                errorElement.classList.add("hidden");
                return true;
            }
        }

        function validatePayment() {
            const paymentMethod = document.querySelector('input[name="payment_method"]:checked');
            const errorElement = document.getElementById("paymentError");
            if (!paymentMethod) {
                errorElement.classList.remove("hidden");
                return false;
            } else {
                errorElement.classList.add("hidden");
                return true;
            }
        }

        function validateTime() {
            const selectedTime = document.getElementById("selected_time").value;
            const errorElement = document.getElementById("timeError");
            if (!selectedTime) {
                errorElement.classList.remove("hidden");
                return false;
            } else {
                errorElement.classList.add("hidden");
                return true;
            }
        }

        function resetSelection() {
            document.getElementById("appointment_date").value = "";
            const div = document.getElementById("available_times");
            div.classList.add("hidden");
            div.innerHTML = "";
            document.getElementById("selected_time").value = "";
            document.getElementById("paymentSection").classList.add("hidden");
            document.getElementById("timeError").classList.add("hidden");
            document.getElementById("paymentError").classList.add("hidden");
            document.getElementById("appointment_date").classList.remove("error-border");
            document.getElementById("dateError").classList.add("hidden");
            // Reset procedure dropdown
            document.getElementById("procedure").value = "";
            document.getElementById("procedure").classList.remove("error-border");
            document.getElementById("procedureError").classList.add("hidden");
        }

        async function showAvailableTimeSlots() {
            const doctor = document.getElementById("doctor").value;
            const date = document.getElementById("appointment_date").value;
            const availableTimesDiv = document.getElementById("available_times");

            availableTimesDiv.innerHTML = "";
            availableTimesDiv.classList.add("hidden");

            if (!doctor || !date) return;

            try {
                const response = await fetch(`/patients/workspace_doctor_times.php?doctor_name=${encodeURIComponent(doctor)}&date=${encodeURIComponent(date)}`);
                if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
                const html = await response.text();
                availableTimesDiv.innerHTML = html;
                availableTimesDiv.classList.remove("hidden");
            } catch (error) {
                availableTimesDiv.innerHTML = `<p class='text-red-500'>Error loading time slots: ${error.message}</p>`;
                availableTimesDiv.classList.remove("hidden");
            }
        }

        function selectTime(time) {
            document.getElementById("selected_time").value = time;
            document.querySelectorAll("#available_times button").forEach(btn => btn.classList.remove("bg-green-500"));
            event.target.classList.add("bg-green-500");
            document.getElementById("paymentSection").classList.remove("hidden");
            validateTime();
        }

        function selectPayment(method) {
            document.querySelectorAll('.payment-option').forEach(option => {
                option.classList.remove('selected');
            });
            event.currentTarget.closest('.payment-option').classList.add('selected');
            document.getElementById(method + 'Radio').checked = true;
            validatePayment();
        }

        function redirectToBooking() {
            window.location.href = "login.php";
        }

        function toggleDropdown(event) {
            event.stopPropagation();
            document.getElementById("loginDropdown").classList.toggle("show");
        }

        window.onclick = function(event) {
            if (!event.target.matches('.dropdown button')) {
                var dropdowns = document.getElementsByClassName("dropdown-content");
                for (var i = 0; i < dropdowns.length; i++) {
                    var openDropdown = dropdowns[i];
                    if (openDropdown.classList.contains('show')) {
                        openDropdown.classList.remove('show');
                    }
                }
            }
        }
        function showModal(message) {
            document.getElementById("modalMessage").textContent = message;
            document.getElementById("errorModal").style.display = "block";
        }

        function closeModal() {
            document.getElementById("errorModal").style.display = "none";
        }

        document.getElementById('appointmentForm').addEventListener('submit', function(e) {
            e.preventDefault();

            const doctorValid = validateField(document.getElementById("doctor"), "doctorError");
            const procedureValid = validateField(document.getElementById("procedure"), "procedureError");
            const dateValid = validateField(document.getElementById("appointment_date"), "dateError");
            const timeValid = validateTime();
            const paymentValid = validatePayment();

            if (!doctorValid || !procedureValid || !dateValid || !timeValid || !paymentValid) {
                showModal("Please complete all required fields correctly.");
                return;
            }

            const paymentMethod = document.querySelector('input[name="payment_method"]:checked').value;
            if (paymentMethod === 'esewa') {
                const doctor = document.getElementById("doctor").value;
                const procedure = document.getElementById("procedure").value;
                const appointmentDate = document.getElementById("appointment_date").value;
                const selectedTime = document.getElementById("selected_time").value;

                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '/project_appointment/payment.php';

                function appendField(name, value) {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = name;
                    input.value = value;
                    form.appendChild(input);
                }

                appendField('doctor', doctor);
                appendField('procedure', procedure);
                appendField('appointment_date', appointmentDate);
                appendField('selected_time', selectedTime);
                appendField('payment_method', 'esewa');
                appendField('amount', '750');

                document.body.appendChild(form);
                form.submit();
            } else {
                this.submit();
            }
        });
    </script>
</body>
</html>
