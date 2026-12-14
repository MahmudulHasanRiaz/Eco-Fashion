<?php
/**
 * Bangladesh districts (64) + thana/upazila lists — same dataset as the
 * Next.js storefront (src/features/checkout/districts.ts; upazila data
 * derived from @bangladeshi/bangladesh-address v3.1.0, MIT). Dhaka
 * first, then alphabetical. Generated — edit the Next source and
 * regenerate rather than hand-editing spellings here.
 *
 * @package Eco_Fashion
 */

defined( 'ABSPATH' ) || exit;

/** District names in display order. */
function eco_fashion_districts() {
	return array('Dhaka', 'Bagerhat', 'Bandarban', 'Barguna', 'Barishal', 'Bhola', 'Bogura', 'Brahmanbaria', 'Chandpur', 'Chapainawabganj', 'Chattogram', 'Chuadanga', 'Cox\'s Bazar', 'Cumilla', 'Dinajpur', 'Faridpur', 'Feni', 'Gaibandha', 'Gazipur', 'Gopalganj', 'Habiganj', 'Jamalpur', 'Jashore', 'Jhalokati', 'Jhenaidah', 'Joypurhat', 'Khagrachhari', 'Khulna', 'Kishoreganj', 'Kurigram', 'Kushtia', 'Lakshmipur', 'Lalmonirhat', 'Madaripur', 'Magura', 'Manikganj', 'Meherpur', 'Moulvibazar', 'Munshiganj', 'Mymensingh', 'Naogaon', 'Narail', 'Narayanganj', 'Narsingdi', 'Natore', 'Netrokona', 'Nilphamari', 'Noakhali', 'Pabna', 'Panchagarh', 'Patuakhali', 'Pirojpur', 'Rajbari', 'Rajshahi', 'Rangamati', 'Rangpur', 'Satkhira', 'Shariatpur', 'Sherpur', 'Sirajganj', 'Sunamganj', 'Sylhet', 'Tangail', 'Thakurgaon');
}

/** Thana/upazila options keyed by district name. */
function eco_fashion_thanas() {
	return array(
		'Dhaka' => array('Mirpur', 'Uttara', 'Mohammadpur', 'Dhanmondi', 'Gulshan', 'Banani', 'Badda', 'Motijheel', 'Jatrabari', 'Tejgaon', 'Rampura', 'Khilgaon', 'Pallabi', 'Kafrul', 'Shyampur', 'Demra', 'Hazaribagh', 'Lalbagh', 'Wari', 'Kotwali', 'Ramna', 'Shahbagh', 'Airport', 'Cantonment', 'Khilkhet', 'Vatara', 'Adabor', 'Sher-e-Bangla Nagar', 'Sutrapur', 'Sabujbagh', 'Dhamrai', 'Dohar', 'Keraniganj', 'Nawabganj', 'Savar'),
		'Bagerhat' => array('Bagerhat Sadar', 'Chitalmari', 'Fakirhat', 'Kachua', 'Mollahat', 'Mongla', 'Morrelganj', 'Rampal', 'Sarankhola'),
		'Bandarban' => array('Bandarban Sadar', 'Alikadam', 'Lama', 'Naikhongchhari', 'Rowangchhari', 'Ruma', 'Thanchi'),
		'Barguna' => array('Barguna Sadar', 'Amtali', 'Bamna', 'Betagi', 'Patharghata', 'Taltali'),
		'Barishal' => array('Barishal Sadar', 'Agailjhara', 'Babuganj', 'Bakerganj', 'Banaripara', 'Gaurnadi', 'Hizla', 'Mehendiganj', 'Muladi', 'Wazirpur'),
		'Bhola' => array('Bhola Sadar', 'Burhanuddin', 'Char Fasson', 'Daulatkhan', 'Lalmohan', 'Manpura', 'Tazumuddin'),
		'Bogura' => array('Bogura Sadar', 'Adamdighi', 'Dhunat', 'Dhupchanchia', 'Gabtali', 'Kahaloo', 'Mokamtola', 'Nandigram', 'Sariakandi', 'Shajahanpur', 'Sherpur', 'Shibganj', 'Sonatala'),
		'Brahmanbaria' => array('Brahmanbaria Sadar', 'Akhaura', 'Ashuganj', 'Bancharampur', 'Bijoynagar', 'Kasba', 'Nabinagar', 'Nasirnagar', 'Sarail'),
		'Chandpur' => array('Chandpur Sadar', 'Faridganj', 'Haimchar', 'Haziganj', 'Kachua', 'Matlab Dakkhin', 'Matlab Uttar', 'Shahrasti'),
		'Chapainawabganj' => array('Chapainawabganj Sadar', 'Bholahat', 'Gomastapur', 'Nachole', 'Shibganj'),
		'Chattogram' => array('Kotwali', 'Pahartali', 'Double Mooring', 'Panchlaish', 'Chandgaon', 'Bayazid', 'Halishahar', 'Patenga', 'Bakalia', 'Chawkbazar', 'Khulshi', 'Akbar Shah', 'Sadarghat', 'Bandar', 'EPZ', 'Anwara', 'Banshkhali', 'Boalkhali', 'Chandanaish', 'Fatikchhari', 'Hathazari', 'Lohagara', 'Mirsharai', 'Patiya', 'Rangunia', 'Raozan', 'Sandwip', 'Satkania', 'Sitakunda', 'Karnaphuli'),
		'Chuadanga' => array('Chuadanga Sadar', 'Alamdanga', 'Damurhuda', 'Jibannagar'),
		'Cox\'s Bazar' => array('Cox\'s Bazar Sadar', 'Chakaria', 'Eidgaon', 'Kutubdia', 'Maheshkhali', 'Pekua', 'Ramu', 'Teknaf', 'Ukhia'),
		'Cumilla' => array('Cumilla Sadar', 'Barura', 'Brahmanpara', 'Burichang', 'Chandina', 'Chauddagram', 'Cumilla Sadar Dakshin', 'Daudkandi', 'Debidwar', 'Homna', 'Laksam', 'Lalmai', 'Meghna', 'Monohorgonj', 'Muradnagar', 'Nangalkot', 'Titas'),
		'Dinajpur' => array('Dinajpur Sadar', 'Biral', 'Birampur', 'Birganj', 'Bochaganj', 'Chirirbandar', 'Ghoraghat', 'Hakimpur', 'Kaharole', 'Khansama', 'Nawabganj', 'Parbatipur', 'Phulbari'),
		'Faridpur' => array('Faridpur Sadar', 'Alfadanga', 'Bhanga', 'Boalmari', 'Charbhadrasan', 'Madhukhali', 'Nagarkanda', 'Sadarpur', 'Shaltha'),
		'Feni' => array('Feni Sadar', 'Chagalnaiya', 'Daganbhuiyan', 'Fulgazi', 'Parshuram', 'Sonagazi'),
		'Gaibandha' => array('Gaibandha Sadar', 'Fulchhari', 'Gobindaganj', 'Palashbari', 'Sadullapur', 'Saghata', 'Sundarganj'),
		'Gazipur' => array('Gazipur Sadar', 'Kaliakair', 'Kaliganj', 'Kapasia', 'Sreepur', 'Tongi East', 'Tongi West'),
		'Gopalganj' => array('Gopalganj Sadar', 'Kashiani', 'Kotalipara', 'Muksudpur', 'Tungipara'),
		'Habiganj' => array('Habiganj Sadar', 'Ajmiriganj', 'Bahubal', 'Baniachang', 'Chunarughat', 'Lakhai', 'Madhabpur', 'Nabiganj', 'Shayestaganj'),
		'Jamalpur' => array('Jamalpur Sadar', 'Baksiganj', 'Dewanganj', 'Islampur', 'Madarganj', 'Melandaha', 'Sarishabari'),
		'Jashore' => array('Jashore Sadar', 'Abhaynagar', 'Bagherpara', 'Chaugachha', 'Jhikargachha', 'Keshabpur', 'Manirampur', 'Sharsha'),
		'Jhalokati' => array('Jhalokati Sadar', 'Kathalia', 'Nalchity', 'Rajapur'),
		'Jhenaidah' => array('Jhenaidah Sadar', 'Harinakunda', 'Kaliganj', 'Kotchandpur', 'Maheshpur', 'Shailkupa'),
		'Joypurhat' => array('Joypurhat Sadar', 'Akkelpur', 'Kalai', 'Khetlal', 'Panchbibi'),
		'Khagrachhari' => array('Khagrachhari Sadar', 'Dighinala', 'Guimara', 'Lakshmichhari', 'Mahalchhari', 'Manikchhari', 'Matiranga', 'Panchhari', 'Ramgarh'),
		'Khulna' => array('Khulna Sadar', 'Aranghata', 'Batiaghata', 'Dacope', 'Daulatpur', 'Dighalia', 'Dumuria', 'Harintana', 'Khalishpur', 'Khan Jahan Ali', 'Koyra', 'Labanchora', 'Paikgachha', 'Phultala', 'Rupsa', 'Sonadanga', 'Terokhada'),
		'Kishoreganj' => array('Kishoreganj Sadar', 'Astagram', 'Bajitpur', 'Bhairab', 'Hossainpur', 'Itna', 'Karimganj', 'Katiadi', 'Kuliarchar', 'Mithamain', 'Nikli', 'Pakundia', 'Tarail'),
		'Kurigram' => array('Kurigram Sadar', 'Bhurungamari', 'Char Rajibpur', 'Chilmari', 'Nageshwari', 'Phulbari', 'Rajarhat', 'Rowmari', 'Ulipur'),
		'Kushtia' => array('Kushtia Sadar', 'Bheramara', 'Daulatpur', 'Khoksa', 'Kumarkhali', 'Mirpur'),
		'Lakshmipur' => array('Lakshmipur Sadar', 'Kamalnagar', 'Raipur', 'Ramganj', 'Ramgati'),
		'Lalmonirhat' => array('Lalmonirhat Sadar', 'Aditmari', 'Hatibandha', 'Kaliganj', 'Patgram'),
		'Madaripur' => array('Madaripur Sadar', 'Dasar', 'Kalkini', 'Rajoir', 'Shibchar'),
		'Magura' => array('Magura Sadar', 'Mohammadpur', 'Shalikha', 'Sreepur'),
		'Manikganj' => array('Manikganj Sadar', 'Daulatpur', 'Ghior', 'Harirampur', 'Saturia', 'Shibalaya', 'Singair'),
		'Meherpur' => array('Meherpur Sadar', 'Gangni', 'Mujibnagar'),
		'Moulvibazar' => array('Moulvibazar Sadar', 'Barlekha', 'Juri', 'Kamalganj', 'Kulaura', 'Rajnagar', 'Sreemangal'),
		'Munshiganj' => array('Munshiganj Sadar', 'Gazaria', 'Lohajang', 'Sirajdikhan', 'Sreenagar', 'Tongibari'),
		'Mymensingh' => array('Mymensingh Sadar', 'Bhaluka', 'Dhobaura', 'Fulbaria', 'Gaffargaon', 'Gauripur', 'Haluaghat', 'Ishwarganj', 'Muktagachha', 'Nandail', 'Phulpur', 'Tarakanda', 'Trishal'),
		'Naogaon' => array('Naogaon Sadar', 'Atrai', 'Badalgachhi', 'Dhamoirhat', 'Manda', 'Mohadevpur', 'Niamatpur', 'Patnitala', 'Porsha', 'Raninagar', 'Sapahar'),
		'Narail' => array('Narail Sadar', 'Kalia', 'Lohagara'),
		'Narayanganj' => array('Narayanganj Sadar', 'Araihazar', 'Bandar', 'Fatullah', 'Rupganj', 'Siddhirganj', 'Sonargaon'),
		'Narsingdi' => array('Narsingdi Sadar', 'Belabo', 'Monohardi', 'Palash', 'Raipura', 'Shibpur'),
		'Natore' => array('Natore Sadar', 'Bagatipara', 'Baraigram', 'Gurudaspur', 'Lalpur', 'Naldanga', 'Singra'),
		'Netrokona' => array('Netrokona Sadar', 'Atpara', 'Barhatta', 'Durgapur', 'Kalmakanda', 'Kendua', 'Khaliajuri', 'Madan', 'Mohanganj', 'Purbadhala'),
		'Nilphamari' => array('Nilphamari Sadar', 'Dimla', 'Domar', 'Jaldhaka', 'Kishoreganj', 'Saidpur'),
		'Noakhali' => array('Noakhali Sadar', 'Begumganj', 'Chatkhil', 'Companyganj', 'Hatia', 'Kabirhat', 'Senbagh', 'Sonaimuri', 'Subarnachar'),
		'Pabna' => array('Pabna Sadar', 'Atgharia', 'Bera', 'Bhangura', 'Chatmohar', 'Faridpur', 'Ishwardi', 'Santhia', 'Sujanagar'),
		'Panchagarh' => array('Panchagarh Sadar', 'Atwari', 'Boda', 'Debiganj', 'Tetulia'),
		'Patuakhali' => array('Patuakhali Sadar', 'Bauphal', 'Dashmina', 'Dumki', 'Galachipa', 'Kalapara', 'Mirzaganj', 'Rangabali'),
		'Pirojpur' => array('Pirojpur Sadar', 'Bhandaria', 'Kaukhali', 'Mathbaria', 'Nazirpur', 'Nesarabad', 'Zianagar'),
		'Rajbari' => array('Rajbari Sadar', 'Baliakandi', 'Goalandaghat', 'Kalukhali', 'Pangsha'),
		'Rajshahi' => array('Bagha', 'Bagmara', 'Boalia', 'Charghat', 'Durgapur', 'Godagari', 'Mohanpur', 'Motihar', 'Paba', 'Puthia', 'Rajpara', 'Shah Makhdum', 'Tanore'),
		'Rangamati' => array('Rangamati Sadar', 'Bagaichhari', 'Barkal', 'Belaichhari', 'Juraichhari', 'Kaptai', 'Kaukhali', 'Langadu', 'Nannerchar', 'Rajasthali'),
		'Rangpur' => array('Rangpur Sadar', 'Badarganj', 'Gangachara', 'Kaunia', 'Mithapukur', 'Pirgachha', 'Pirganj', 'Taraganj'),
		'Satkhira' => array('Satkhira Sadar', 'Assasuni', 'Debhata', 'Kalaroa', 'Kaliganj', 'Shyamnagar', 'Tala'),
		'Shariatpur' => array('Shariatpur Sadar', 'Bhedarganj', 'Damudya', 'Gosairhat', 'Jajira', 'Naria'),
		'Sherpur' => array('Sherpur Sadar', 'Jhenaigati', 'Nakla', 'Nalitabari', 'Sreebardi'),
		'Sirajganj' => array('Sirajganj Sadar', 'Belkuchi', 'Chauhali', 'Kamarkhanda', 'Kazipur', 'Raiganj', 'Shahjadpur', 'Tarash', 'Ullahpara'),
		'Sunamganj' => array('Sunamganj Sadar', 'Bishwambharpur', 'Chhatak', 'Derai', 'Dharmapasha', 'Dowarabazar', 'Jagannathpur', 'Jamalganj', 'Madhyanagar', 'Shantiganj', 'Sulla', 'Tahirpur'),
		'Sylhet' => array('Sylhet Sadar', 'Balaganj', 'Beanibazar', 'Bishwanath', 'Companiganj', 'Dakshin Surma', 'Fenchuganj', 'Golapganj', 'Gowainghat', 'Jaintiapur', 'Kanaighat', 'Osmaninagar', 'Zakiganj'),
		'Tangail' => array('Tangail Sadar', 'Basail', 'Bhuapur', 'Delduar', 'Dhanbari', 'Ghatail', 'Gopalpur', 'Kalihati', 'Madhupur', 'Mirzapur', 'Nagarpur', 'Sakhipur'),
		'Thakurgaon' => array('Thakurgaon Sadar', 'Baliadangi', 'Haripur', 'Pirganj', 'Ranisankail'),
	);
}
