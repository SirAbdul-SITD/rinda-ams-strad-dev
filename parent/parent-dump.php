
<?php
require 'db.php';



function sendWelcomeEmail($email, $fullName, $maskedPhoneNumber)
{
    $subject = 'Welcome to Grithall Academy School Portal';
    $message = "
    <!DOCTYPE html>
    <html lang='en'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <style>
            body {
                font-family: Arial, sans-serif;
                background-color: #f4f4f4;
                color: #333;
            }
            .container {
                background-color: #ffffff;
                padding: 20px;
                margin: 20px auto;
                border-radius: 8px;
                box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
                max-width: 600px;
            }
            .button {
                background-color: #4CAF50;
                border: none;
                color: white;
                padding: 10px 20px;
                text-align: center;
                text-decoration: none;
                display: inline-block;
                font-size: 16px;
                margin: 4px 2px;
                cursor: pointer;
                border-radius: 8px;
            }
            .button:hover {
                background-color: #45a049;
            }
            .header {
                text-align: center;
                padding-bottom: 20px;
                border-bottom: 1px solid #dddddd;
            }
            .content {
                margin-top: 20px;
            }
            .content p {
                line-height: 1.6;
            }
            .footer {
                margin-top: 30px;
                padding-top: 20px;
                border-top: 1px solid #dddddd;
                text-align: center;
                font-size: 0.9em;
                color: #666666;
            }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>Account Created Successfully</h1>
            </div>
            <div class='content'>
                <p>We are delighted to inform you that your account has been successfully created on the Grithall Academy School Portal.</p>
                <p>Please use your email address as the username and your complete phone number as the password.</p>
                <p><strong>Username:</strong> $email</p>
                <p><strong>Password:</strong> $maskedPhoneNumber</p>
                <p>You can log in to the portal by clicking the button below:</p>
                <p><a href='https://parent.grithallacademy.com.ng/login.php' class='button'>Login to Portal</a></p>
                <p>On your dashboard, you will be able to manage your children's fees and view their results.</p>
                <p>For security reasons, please do not share your login details with anyone. If you have any questions, feel free to contact our support team.</p>
            </div>
            <div class='footer'>
                <p>Thank you,<br>The GHA Rinda AMS Team</p>
                <p>This is an automated message. Please do not reply to this email.</p>
            </div>
        </div>
    </body>
    </html>";

    // To send HTML mail, the Content-type header must be set
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";

    // Additional headers
    $headers .= 'From: Grithall Academy <noreply@grithallacademy.com.ng>' . "\r\n";
    $headers .= 'X-Mailer: PHP/' . phpversion();

    // Send email
    if (mail($email, $subject, $message, $headers)) {
        echo "Email sent successfully to $email<br>";
    } else {
        echo "Failed to send email to $email<br>";
    }
}




function insertParentsData($contacts, $pdo)
{
    try {
        foreach ($contacts as $contact) {
            $firstName = $contact['First Name'];
            $lastName = $contact['Last Name'];
            $email = $contact['Email Address'];
            $phoneNumber = $contact['Phone Number'];
            $address = isset($contact['Office Address']) ? $contact['Office Address'] : '';
            $state = isset($contact['State']) ? $contact['State'] : '';
            $occupation = isset($contact['Occupation']) ? $contact['Occupation'] : '';
            $password = password_hash($phoneNumber, PASSWORD_BCRYPT);

            // $query = "INSERT INTO parents (firstName, lastName, email, phoneNumber, address, state, occupation, password)
            //           VALUES (:firstName, :lastName, :email, :phoneNumber, :address, :state, :occupation, :password)";
            // $stmt = $pdo->prepare($query);
            // $stmt->bindParam(':firstName', $firstName, PDO::PARAM_STR);
            // $stmt->bindParam(':lastName', $lastName, PDO::PARAM_STR);
            // $stmt->bindParam(':email', $email, PDO::PARAM_STR);
            // $stmt->bindParam(':phoneNumber', $phoneNumber, PDO::PARAM_STR);
            // $stmt->bindParam(':address', $address, PDO::PARAM_STR);
            // $stmt->bindParam(':state', $state, PDO::PARAM_STR);
            // $stmt->bindParam(':occupation', $occupation, PDO::PARAM_STR);
            // $stmt->bindParam(':password', $password, PDO::PARAM_STR);
            // $stmt->execute();


            // Mask the phone number
            $maskedPhoneNumber = substr($phoneNumber, 0, 3) . '*****' . substr($phoneNumber, -3);

            // Send welcome email
            $fullName = $firstName . ' ' . $lastName;
            sendWelcomeEmail($email, $fullName, $maskedPhoneNumber);

        }
        echo 'All contacts have been inserted successfully.';
    } catch (Exception $e) {
        echo 'Error: ' . $e->getMessage();
    }
}

$contacts = [
    ['First Name' => 'Root', 'Last Name' => 'Admin', 'Email Address' => 'sirabdulsitd@gmail.com', 'Phone Number' => 'alislam0000', 'Office Address' => 'Rmrdc', 'State' => 'Abuja', 'Occupation' => 'Software Engineer']
    //  ['First Name' => 'Zainab', 'Last Name' => 'Abubakar', 'Email Address' => 'zaynabaobankole@gmail.com', 'Phone Number' => '08036518181', 'Office Address' => 'Rmrdc', 'State' => 'Abuja', 'Occupation' => 'Civil servant'],
    // ['First Name' => 'Fatima', 'Last Name' => 'Adamu', 'Email Address' => 'titihidaya@gmail.com', 'Phone Number' => '08100971980', 'Office Address' => 'None', 'State' => 'FCT-Abuja', 'Occupation' => 'Home Maker'],
    // ['First Name' => 'Fatima', 'Last Name' => 'Usman', 'Email Address' => 'fatimasallaci91@gmail.com', 'Phone Number' => '08060829574', 'Office Address' => '', 'State' => 'Niger/Abuja', 'Occupation' => 'Business woman'],
    // ['First Name' => 'Latifat', 'Last Name' => 'Abimbola', 'Email Address' => 'latifatabimbola7@gmail.com', 'Phone Number' => '07039568163', 'Office Address' => 'None', 'State' => 'Abuja', 'Occupation' => 'Business'],
    // ['First Name' => 'Samira', 'Last Name' => 'Bashir', 'Email Address' => 'symba88@gmail.com', 'Phone Number' => '08039683446', 'Office Address' => 'Plot 712, Dawaki extension layout behind pan Africa paralegal dawaki abuja studies n', 'State' => 'Fct, Abuja', 'Occupation' => 'Teacher'],
    // ['First Name' => 'Rahimat', 'Last Name' => 'Abubakar', 'Email Address' => 'rahimatuabubakar47@gmail.com', 'Phone Number' => '07036687879', 'Office Address' => 'House No B56 mike tarfa street Sunshine Estate, Off 69road 6th avenue Gwarimpa,abuja.', 'State' => 'Abuja', 'Occupation' => 'Public servant'],
    // ['First Name' => 'Azunmi Mariam', 'Last Name' => 'Jibril', 'Email Address' => 'gabimariamazunmi@gmail.com', 'Phone Number' => '080', 'Office Address' => 'UBEC building no 7 gwani streets wuse zone 4 Abuja', 'State' => 'CAD Zone , Plote  C5-C7 Dawaki District . Opp Gwarinpa  City  Gate abuja .', 'Occupation' => 'Civil servant'],
    // ['First Name' => 'Sadiq', 'Last Name' => 'Rabi Eneze', 'Email Address' => 'rabisadiq45@gmail.com', 'Phone Number' => '09037926633', 'Office Address' => 'Grithall Academy Behinde Pan African, Harmony estate off news engIneering road', 'State' => 'Dawaki Abuja', 'Occupation' => 'Teaching'],
    // ['First Name' => 'Zainab', 'Last Name' => 'Kashim', 'Email Address' => 'momohkashim48@gmail.com', 'Phone Number' => '08164655454', 'Office Address' => 'None', 'State' => 'FCT', 'Occupation' => 'Business'],
    // ['First Name' => 'Jamila', 'Last Name' => 'Shuaibu', 'Email Address' => 'jamieshuayb@gmail.com', 'Phone Number' => '08132518798', 'Office Address' => '', 'State' => 'Abuja', 'Occupation' => ''],
    // ['First Name' => 'Aisha', 'Last Name' => 'Aliyu', 'Email Address' => 'ayshameelux@gmail.com', 'Phone Number' => '08169505097', 'Office Address' => 'Harmony Estate - News Engineering, No 10 Aburu Street', 'State' => 'Dawaki FCT', 'Occupation' => 'Trader'],
    // ['First Name' => 'Badiya', 'Last Name' => 'Aminu-mohammed', 'Email Address' => 'badeesh@yahoo.com', 'Phone Number' => '08099597466', 'Office Address' => 'Utako', 'State' => 'FCT', 'Occupation' => 'Humanitarian worker'],
    // ['First Name' => 'Latifah', 'Last Name' => 'Abubakar', 'Email Address' => 'mamateegirl@gmail.com', 'Phone Number' => '07036016038', 'Office Address' => 'AIS Gwarinpa', 'State' => 'FCT/ Abuja', 'Occupation' => 'Counsellor'],
    // ['First Name' => 'Hauwa', 'Last Name' => 'Ibrahim', 'Email Address' => 'hauwawalida555@gmail.com', 'Phone Number' => '08030801547', 'Office Address' => '', 'State' => 'Abuja', 'Occupation' => 'Student'],
    // ['First Name' => 'Rabi', 'Last Name' => 'Suleiman', 'Email Address' => 'rabisuleiman1@gmail.com', 'Phone Number' => '08141575417', 'Office Address' => 'Asokoro', 'State' => 'Abuja', 'Occupation' => 'Civil servant'],
    // ['First Name' => 'Khadijah', 'Last Name' => 'MuhammadTajudeen Raji', 'Email Address' => 'khadijahtajudeen24@gmail.com', 'Phone Number' => '08167013536', 'Office Address' => 'None', 'State' => 'Oyo/And ja', 'Occupation' => 'Business'],
    // ['First Name' => 'Kudirat', 'Last Name' => 'Sule', 'Email Address' => 'qudirat1992@gmail.com', 'Phone Number' => '07064582999', 'Office Address' => 'Grit Hall academy, Dawaki, Abuja', 'State' => 'Abuja', 'Occupation' => 'Teaching'],
    // ['First Name' => 'Hawwa', 'Last Name' => 'Sani', 'Email Address' => 'saneehawwa@gmail.com', 'Phone Number' => '07063878145', 'Office Address' => 'National Space Research and Development Agency (NASRDA)', 'State' => 'FCT/Abuja', 'Occupation' => 'Civil Servant'],
    // ['First Name' => 'Amudalat', 'Last Name' => 'Jaji Abdulkadir', 'Email Address' => 'hammybabi@gmail.com', 'Phone Number' => '09039359332', 'Office Address' => 'None', 'State' => 'FCT', 'Occupation' => 'Business'],
    // ['First Name' => 'Hauwa', 'Last Name' => 'Iyima', 'Email Address' => 'hauweeiyima@gmail.com', 'Phone Number' => '08036057258', 'Office Address' => 'No.4 Border Communities Development Agency, Augustus Aikhomou way, Utako District AbujaAugustus Aikhomou street', 'State' => 'Abuja/ Lafia', 'Occupation' => 'Public servant'],
    // ['First Name' => 'Halima', 'Last Name' => 'Lawal', 'Email Address' => 'halimakabir321@gmail.com', 'Phone Number' => '08160667167', 'Office Address' => 'Army Command and Naowa Hospital Abuja', 'State' => 'ABUJA', 'Occupation' => 'Health worker'],
    // ['First Name' => 'Binta', 'Last Name' => 'Abdulmumin', 'Email Address' => 'bintasedick@gmail.com', 'Phone Number' => '08034000688', 'Office Address' => 'Maxair', 'State' => 'Abuja', 'Occupation' => 'Civil servant'],
    // ['First Name' => 'Amina', 'Last Name' => 'Sani', 'Email Address' => 'aminasani1983@gmail.com', 'Phone Number' => '07039291547', 'Office Address' => '', 'State' => 'Abuja', 'Occupation' => 'Civil servant'],
    // ['First Name' => 'Khadijah', 'Last Name' => 'Lawal', 'Email Address' => 'laitanoye@gmail.com', 'Phone Number' => '08035922055', 'Office Address' => 'Suite 5 & 6 DBM Plaza, Amino Kano Crescent, Wuse II', 'State' => 'Abuja', 'Occupation' => 'Lawyer'],
    // ['First Name' => 'mijinyawa', 'Last Name' => 'Amina Muhammad', 'Email Address' => 'aminamijinyawam@gmail.com', 'Phone Number' => '08103965168', 'Office Address' => 'plot 270 malam musa street,zone 6 dawaki.', 'State' => 'Abuja', 'Occupation' => 'student'],
    // ['First Name' => 'Rukkaya', 'Last Name' => 'Sambo', 'Email Address' => 'rukayasambo@gmail.com', 'Phone Number' => '080304466238', 'Office Address' => '', 'State' => 'Same as Father', 'Occupation' => 'Home Maker'],
    // ['First Name' => 'Kafilat', 'Last Name' => 'Mustapha', 'Email Address' => 'kafilatmustapha97@gmail.com', 'Phone Number' => '08100108666', 'Office Address' => 'No. 18 Gaborone Street, Wuse Zone 2', 'State' => 'Abuja', 'Occupation' => 'Business'],
    // ['First Name' => 'Sakina', 'Last Name' => 'Hashim', 'Email Address' => '', 'Phone Number' => '07042979794', 'Office Address' => '', 'State' => '', 'Occupation' => ''],
    // ['First Name' => 'Yusuf', 'Last Name' => 'Aisha', 'Email Address' => 'ayee.kande@yahoo.com', 'Phone Number' => '08099441473', 'Office Address' => 'Custamary court of appeal utako back of chida hotel fct abuja', 'State' => 'Abuja', 'Occupation' => 'Civil servant'],
    // ['First Name' => 'Aisha', 'Last Name' => 'Muktar', 'Email Address' => 'ashapolo22@gmail.com', 'Phone Number' => '07060945628', 'Office Address' => '', 'State' => 'Abuja', 'Occupation' => 'Business woman'],
    // ['First Name' => 'Halima', 'Last Name' => 'Umar Jarengol', 'Email Address' => '', 'Phone Number' => '07055700334', 'Office Address' => 'Sulei.m.Aigbe street house number 26 dawaki extension abuja', 'State' => '', 'Occupation' => 'House wife'],
    // ['First Name' => 'Salamatu', 'Last Name' => 'Tasi\'u', 'Email Address' => 'salmatas76@yahoo.com', 'Phone Number' => '07033653572', 'Office Address' => 'Self-employed', 'State' => 'Abuja', 'Occupation' => 'Business'],
    // ['First Name' => 'Nailatu', 'Last Name' => 'Hamza', 'Email Address' => 'naila30hamza@gmail.com', 'Phone Number' => '08050958225', 'Office Address' => '', 'State' => 'Abuja FCT', 'Occupation' => 'Civil Servant'],

    // ['First Name' => 'Ismail', 'Last Name' => 'Bankole', 'Email Address' => 'olawale.bankole@gmail.com', 'Phone Number' => '07065731274', 'Office Address' => '1abubakar close dawaki abuja', 'State' => 'Abuja', 'Occupation' => 'Analyst'],

    // ['First Name' => 'Zahraddeen', 'Last Name' => 'Mamman', 'Email Address' => 'shugaba001@gmail.com', 'Phone Number' => '08026721627', 'Office Address' => 'Nigeria Customs Service HQ, Wuse zone 3 Abuja', 'State' => 'FCT-Abuja', 'Occupation' => 'Public Servant'],

    // ['First Name' => 'Abdulkadir', 'Last Name' => 'Ndaliman', 'Email Address' => 'abdulndaliman@gmail.com', 'Phone Number' => '08037140649', 'Office Address' => '', 'State' => 'Niger/Abuja', 'Occupation' => 'Business man'],

    // ['First Name' => 'Ismail', 'Last Name' => 'Bankole', 'Email Address' => 'olawale.bankole@gmail.com', 'Phone Number' => '07065721274', 'Office Address' => '1abubakar close harmony estate dawaki', 'State' => 'Abuja', 'Occupation' => 'Analysis'],

    // ['First Name' => 'Yunusa', 'Last Name' => 'Abimbola', 'Email Address' => 'latifatabimbola7@gmail.com', 'Phone Number' => '07039568163', 'Office Address' => 'Dr goddy Adams Street dawaki', 'State' => '', 'Occupation' => 'Builders', 'Photo' => ''],

    // ['First Name' => 'Mohammed', 'Last Name' => 'Suleiman', 'Email Address' => 'mohnawal9@gmail.com', 'Phone Number' => '08069559344', 'Office Address' => 'Plot 420 tigris crescent off aguiyi ironsi street maitama Abuja.', 'State' => 'Fct, Abuja', 'Occupation' => 'Civil servant'],

    // ['First Name' => 'Anis', 'Last Name' => 'Adam', 'Email Address' => 'anissangari@gmail.com', 'Phone Number' => '08032322885', 'Office Address' => 'House No B56 mike tarfa street Sunshine Estate, Off 69road 6th avenue Gwarimpa,abuja.', 'State' => 'Abuja', 'Occupation' => 'Legal practioner'],

    // ['First Name' => 'Abubakar', 'Last Name' => 'Wonchiko Abdullahi', 'Email Address' => 'abdulsidiqaka@gmail.com', 'Phone Number' => '08031331817', 'Office Address' => 'Dawaki village', 'State' => 'CAD Zone , Plote  C5-C7 Dawaki District . Opp Gwarinpa  City  Gate abuja .', 'Occupation' => 'TRADER'],

    // ['First Name' => 'Tijjani', 'Last Name' => 'Usman', 'Email Address' => 'uzzylaa@gmail.com', 'Phone Number' => '08065897955', 'Office Address' => 'No4 lobito cresent', 'State' => 'Dawaki Abuja', 'Occupation' => 'Business'],

    // ['First Name' => 'Kashim', 'Last Name' => 'Momoh', 'Email Address' => 'momohkashim48@gmail.com', 'Phone Number' => '07036694278', 'Office Address' => 'Central Bank of Nigeria headquarters Abuja', 'State' => 'FCT', 'Occupation' => 'Lift Technician'],

    // ['First Name' => 'Mukhtar', 'Last Name' => 'Alhassan', 'Email Address' => 'ogaboss4u@gmail.com', 'Phone Number' => '08036263532', 'Office Address' => '', 'State' => 'Abuja', 'Occupation' => ''],

    // ['First Name' => 'Dahiru', 'Last Name' => 'Aliyu', 'Email Address' => 'aliyudahiru61@gmail.com', 'Phone Number' => '08039314294', 'Office Address' => 'Area 3, Garki - Abuja', 'State' => 'FCT, Abuja', 'Occupation' => 'Public Servant'],

    // ['First Name' => 'Buhari', 'Last Name' => 'Aminu', 'Email Address' => 'buhari132@yahoo.com', 'Phone Number' => '+234 803 640 6032', 'Office Address' => '3rd avenue gwarimpa', 'State' => 'FCT', 'Occupation' => 'Private'],

    // ['First Name' => 'Mustapha', 'Last Name' => 'Abubakar', 'Email Address' => 'feelmusty@yahoo.com', 'Phone Number' => '08035968138', 'Office Address' => 'Jamb Lafia', 'State' => 'Lafia / Nasarawa', 'Occupation' => 'Civil servant'],

    // ['First Name' => 'Ahmad Ghazali', 'Last Name' => 'Bukar', 'Email Address' => 'ghazalibk5@gmail.com', 'Phone Number' => '08067820770', 'Office Address' => 'Ministry of foreign affairs Abuja', 'State' => 'Abuja FCT', 'Occupation' => 'Civil servant'],

    // ['First Name' => 'Muhammed', 'Last Name' => 'Lawal', 'Email Address' => 'donmido@gmail.com', 'Phone Number' => '08073885875', 'Office Address' => 'Kado', 'State' => 'Abuja', 'Occupation' => 'Civil servant'],

    // ['First Name' => 'MuhammadTajudeen', 'Last Name' => 'MuhammadRiji', 'Email Address' => 'tajraj_3534@gmail.com', 'Phone Number' => '08039655530', 'Office Address' => 'Dawaki', 'State' => 'Oyo/Abuja', 'Occupation' => 'Self employed'],

    // ['First Name' => 'Ibrahim', 'Last Name' => 'Isah', 'Email Address' => 'princeokema1@gmail.com', 'Phone Number' => '08057757507', 'Office Address' => 'NAF Valley Estate, Abacha barracks, Abuja', 'State' => 'Abuja', 'Occupation' => 'Asst. Admin NAF Properties Limited'],

    // ['First Name' => 'Shehu', 'Last Name' => '', 'Email Address' => '', 'Phone Number' => '08054346842', 'Office Address' => 'Ademola Adetukubo wuseii', 'State' => 'Abuja', 'Occupation' => 'Civil Servant'],

    // ['First Name' => 'Abdallah', 'Last Name' => 'Musa', 'Email Address' => 'deeabdallah@gmail.com', 'Phone Number' => '07038383294', 'Office Address' => '', 'State' => 'FCT/Abuja', 'Occupation' => 'Civil Servant'],

    // ['First Name' => 'Aliyu', 'Last Name' => 'Jaji Suleiman', 'Email Address' => 'alimson12@gmail.com', 'Phone Number' => '08036109161', 'Office Address' => 'Nil', 'State' => 'FCT', 'Occupation' => 'Engineer'],

    // ['First Name' => 'Mohammed', 'Last Name' => 'Omadefu', 'Email Address' => 'mnaali.2000@gmail.com', 'Phone Number' => '08032055811', 'Office Address' => 'Nasarawa state House of Assembly, shendam road Lafia Nasarawa state', 'State' => 'Lafia/FCT', 'Occupation' => 'Legislature'],

    // ['First Name' => 'Kabir', 'Last Name' => 'Abubakar', 'Email Address' => 'kabirabubakar16@gmail.com', 'Phone Number' => '08062469737', 'Office Address' => 'NCCE BUILDING (CBD)', 'State' => 'ABUJA', 'Occupation' => 'PUBLIC SERVANT'],

    // ['First Name' => 'Abdulmumin', 'Last Name' => 'Abdul', 'Email Address' => 'bintasedick@gmail.com', 'Phone Number' => '07037071400', 'Office Address' => 'Maxair', 'State' => 'Abuja', 'Occupation' => 'Civil servant'],

    // ['First Name' => 'Rabiu', 'Last Name' => 'Saudu', 'Email Address' => 'rabiusaidu@gmail.com', 'Phone Number' => '07038083352', 'Office Address' => 'Garlic mall', 'State' => 'Abuja', 'Occupation' => 'Lawyer'],

    // ['First Name' => 'Lukman Ademola', 'Last Name' => 'LAWAL', 'Email Address' => 'demolawaluk@gmail.com', 'Phone Number' => '08035954830', 'Office Address' => 'FCT Public Health Emergency Operations Centre (PHEOC), APDC Complex, Peace Road, Area 11', 'State' => 'Abuja', 'Occupation' => 'Medical Epidemiologists'],

    // ['First Name' => 'Mubarak', 'Last Name' => 'Aminu Jibrin', 'Email Address' => 'mubarakjibrin@gmail.com', 'Phone Number' => '08036432633', 'Office Address' => 'jaiz bank garki 2(head office)', 'State' => 'Abuja', 'Occupation' => 'Human resources Management'],

    // ['First Name' => 'Umar', 'Last Name' => 'Hamidu', 'Email Address' => 'hamidlaf19@gmail.com', 'Phone Number' => '08061685922', 'Office Address' => 'Central Bank of Nigeria, Plot 33, Tafawa Balewa Way, Central Business District, Abuja.', 'State' => 'FCT, Abuja', 'Occupation' => 'Public Servant'],

    // ['First Name' => 'Abdulafeez', 'Last Name' => 'Olayiwola', 'Email Address' => 'olafiz001@gmail.com', 'Phone Number' => '07060738233', 'Office Address' => '40 Bendel Street, Area 2 Garki', 'State' => 'Abuja', 'Occupation' => 'Business'],

    // ['First Name' => 'Auwal', 'Last Name' => 'Wali', 'Email Address' => 'aamwali@yahoo.com', 'Phone Number' => '09032979794', 'Office Address' => 'Bole International Airport, Addis Ababa, Ethiopia', 'State' => '', 'Occupation' => 'Pilot'],

    // ['First Name' => 'Yusuf', 'Last Name' => 'Aisha', 'Email Address' => 'ayee.kande@yahoo.com', 'Phone Number' => '08099441473', 'Office Address' => 'Customary court of appeal utaki back of chida hotel fct Abuja', 'State' => 'Abuja', 'Occupation' => 'Civil servant'],

    // ['First Name' => 'Muktar', 'Last Name' => 'Salihu', 'Email Address' => '', 'Phone Number' => '09099996088', 'Office Address' => '', 'State' => 'Abuja', 'Occupation' => 'Business man / politician', 'Photo' => ''],

    // ['First Name' => 'Adamu', 'Last Name' => 'Umaru waniyo', 'Email Address' => 'Sulei. M.Aigbe house number 26 dawaki extension abuja', 'Phone Number' => '08034534108', 'Office Address' => 'Katampe extension', 'State' => 'Abuja', 'Occupation' => 'Business'],

    // ['First Name' => 'Shehu Mohammed', 'Last Name' => 'Tasi\'u', 'Email Address' => 'pazee76@gmail.com', 'Phone Number' => '07037370464', 'Office Address' => 'Naval War College Calabar', 'State' => 'Abuja', 'Occupation' => 'Personnel (Commodore)']

];

insertParentsData($contacts, $pdo);
?>
