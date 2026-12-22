<?php
include("./Assets/Connection/Connection.php");
include("./Assets/Includes/Auth.php");

$stations = [];
$stRes = $Con->query("SELECT s.station_id, s.station_name, d.district_name FROM tbl_station s INNER JOIN tbl_district d ON s.district_id = d.district_id ORDER BY s.station_name");
if ($stRes) {
    while ($stRow = $stRes->fetch_assoc()) {
        $stations[] = $stRow;
    }
}

$guestSearchDone = false;
$guestTrains = [];
if (isset($_GET['from_station'], $_GET['to_station']) && (int)$_GET['from_station'] > 0 && (int)$_GET['to_station'] > 0) {
    $guestSearchDone = true;
    $fromSt = (int)$_GET['from_station'];
    $toSt = (int)$_GET['to_station'];
    $stmtSearch = $Con->prepare("SELECT ts.trainstation_id, ts.trainstation_ticketprice, t.train_id, t.train_name, t.train_number, t.train_details, s1.station_name AS from_name, s2.station_name AS to_name FROM tbl_trainstation ts INNER JOIN tbl_train t ON ts.train_id = t.train_id INNER JOIN tbl_station s1 ON ts.fromstation_id = s1.station_id INNER JOIN tbl_station s2 ON ts.tostation_id = s2.station_id WHERE ts.fromstation_id = ? AND ts.tostation_id = ?");
    if ($stmtSearch) {
        $stmtSearch->bind_param("ii", $fromSt, $toSt);
        $stmtSearch->execute();
        $resSearch = $stmtSearch->get_result();
        while ($tr = $resSearch->fetch_assoc()) {
            $guestTrains[] = $tr;
        }
        $stmtSearch->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <title>RAILCONNECT - Railway Reservation System</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    
    <link href="https://fonts.googleapis.com/css?family=Poppins:200,300,400,500,600,700" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css?family=Abril+Fatface" rel="stylesheet">

    <link rel="stylesheet" href="./Assets/Templates/Main/css/open-iconic-bootstrap.min.css">
    <link rel="stylesheet" href="./Assets/Templates/Main/css/animate.css">
    
    <link rel="stylesheet" href="./Assets/Templates/Main/css/owl.carousel.min.css">
    <link rel="stylesheet" href="./Assets/Templates/Main/css/owl.theme.default.min.css">
    <link rel="stylesheet" href="./Assets/Templates/Main/css/magnific-popup.css">

    <link rel="stylesheet" href="./Assets/Templates/Main/css/aos.css">

    <link rel="stylesheet" href="./Assets/Templates/Main/css/ionicons.min.css">

    <link rel="stylesheet" href="./Assets/Templates/Main/css/bootstrap-datepicker.css">
    <link rel="stylesheet" href="./Assets/Templates/Main/css/jquery.timepicker.css">

    
    <link rel="stylesheet" href="./Assets/Templates/Main/css/flaticon.css">
    <link rel="stylesheet" href="./Assets/Templates/Main/css/icomoon.css">
    <link rel="stylesheet" href="./Assets/Templates/Main/css/style.css">
  </head>
  <body>
    
	  <nav class="navbar navbar-expand-lg navbar-dark ftco_navbar bg-dark ftco-navbar-light" id="ftco-navbar">
	    <div class="container">
	      <a class="navbar-brand" href="Index.php">RAILCONNECT</a>
	      <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#ftco-nav" aria-controls="ftco-nav" aria-expanded="false" aria-label="Toggle navigation">
	        <span class="oi oi-menu"></span> Menu
	      </button>

	      <div class="collapse navbar-collapse" id="ftco-nav">
	        <ul class="navbar-nav ml-auto">
	          <li class="nav-item active"><a href="Index.php" class="nav-link">Home</a></li>
	          <?php if (!empty($_SESSION['uid'])): ?>
	            <li class="nav-item"><a href="User/HomePage.php" class="nav-link">Dashboard</a></li>
	            <li class="nav-item"><a href="User/TrainStation.php" class="nav-link">Search Trains</a></li>
	            <li class="nav-item"><a href="User/Booking.php" class="nav-link">My Bookings</a></li>
	            <li class="nav-item"><a href="User/Payment.php" class="nav-link">Payments</a></li>
	            <li class="nav-item"><a href="Guest/Logout.php" class="nav-link">Logout</a></li>
	          <?php elseif (!empty($_SESSION['aid'])): ?>
	            <li class="nav-item"><a href="Admin/Homepage.php" class="nav-link">Admin Panel</a></li>
	            <li class="nav-item"><a href="Guest/Logout.php" class="nav-link">Logout</a></li>
	          <?php else: ?>
	            <li class="nav-item"><a href="Guest/Login.php" class="nav-link">Login</a></li>
	            <li class="nav-item"><a href="Guest/UserRegistration.php" class="nav-link">Registration</a></li>
	          <?php endif; ?>
	        </ul>
	      </div>
	    </div>
	  </nav>
    <!-- END nav -->
    
    <div class="hero-wrap js-fullheight" style="background-image: url(./Assets/Templates/Main/images/Train1.jpg);">
      <div class="overlay"></div>
      <div class="container">
        <div class="row no-gutters slider-text js-fullheight align-items-center justify-content-start" data-scrollax-parent="true">
          <div class="col-md-9 ftco-animate mb-5 pb-5 text-center text-md-left" data-scrollax=" properties: { translateY: '70%' }">
            <h1 class="mb-4" data-scrollax="properties: { translateY: '30%', opacity: 1.6 }">Travel <br>At your Convinence</h1>
            <p data-scrollax="properties: { translateY: '30%', opacity: 1.6 }">"Ride the rails with comfort,speed,reliability-Your jounrney starts here."</p>
          </div>
        </div>
      </div>
    </div>

    <section class="ftco-section justify-content-end ftco-search">
    	<div class="container-wrap ml-auto">
    		<div class="row no-gutters">
          <div class="col-md-12 nav-link-wrap">
            <div class="nav nav-pills justify-content-center text-center" id="v-pills-tab" role="tablist" aria-orientation="vertical">
              <a class="nav-link active" id="v-pills-1-tab" data-toggle="pill" href="#v-pills-1" role="tab" aria-controls="v-pills-1" aria-selected="true">Search Trains</a>

              <a class="nav-link" id="v-pills-2-tab" href="<?php echo !empty($_SESSION['uid']) ? 'User/Feedback.php' : 'Guest/Login.php'; ?>">Feedback</a>

              <a class="nav-link" id="v-pills-3-tab" href="<?php echo !empty($_SESSION['uid']) ? 'User/Complaint.php' : 'Guest/Login.php'; ?>">Complaint</a> 
            </div>
          </div>
          <div class="col-md-12 tab-wrap">
            
            <div class="tab-content p-4 px-5" id="v-pills-tabContent">

              <div class="tab-pane fade show active" id="v-pills-1" role="tabpanel" aria-labelledby="v-pills-nextgen-tab">
              	<form action="Index.php#search-results" method="get" class="search-destination">
              		<div class="row">
              			<div class="col-md align-items-end">
              				<div class="form-group">
              					<label for="from_station">From Station</label>
	              				<div class="form-field">
	              					<div class="select-wrap">
			                      <div class="icon"><span class="ion-ios-arrow-down"></span></div>
			                      <select name="from_station" id="from_station" class="form-control" required>
			                        <option value="">Select Departure</option>
			                        <?php foreach ($stations as $st): ?>
			                          <option value="<?php echo (int)$st['station_id']; ?>" <?php echo (isset($_GET['from_station']) && (int)$_GET['from_station'] === (int)$st['station_id']) ? 'selected' : ''; ?>>
			                            <?php echo e($st['station_name'] . " (" . $st['district_name'] . ")"); ?>
			                          </option>
			                        <?php endforeach; ?>
			                      </select>
			                    </div>
					              </div>
				              </div>
              			</div>
              			<div class="col-md align-items-end">
              				<div class="form-group">
              					<label for="to_station">To Station</label>
              					<div class="form-field">
	              					<div class="select-wrap">
			                      <div class="icon"><span class="ion-ios-arrow-down"></span></div>
			                      <select name="to_station" id="to_station" class="form-control" required>
			                        <option value="">Select Destination</option>
			                        <?php foreach ($stations as $st): ?>
			                          <option value="<?php echo (int)$st['station_id']; ?>" <?php echo (isset($_GET['to_station']) && (int)$_GET['to_station'] === (int)$st['station_id']) ? 'selected' : ''; ?>>
			                            <?php echo e($st['station_name'] . " (" . $st['district_name'] . ")"); ?>
			                          </option>
			                        <?php endforeach; ?>
			                      </select>
			                    </div>
					              </div>
				              </div>
              			</div>
              			<div class="col-md align-items-end">
              				<div class="form-group">
              					<label for="travel_date">Journey Date</label>
              					<div class="form-field">
					                <input type="date" name="travel_date" id="travel_date" class="form-control" min="<?php echo date('Y-m-d'); ?>" value="<?php echo e($_GET['travel_date'] ?? date('Y-m-d')); ?>">
					              </div>
				              </div>
              			</div>
              			<div class="col-md align-self-end">
              				<div class="form-group">
              					<div class="form-field">
					                <input type="submit" value="Search Trains" class="form-control btn btn-primary">
					              </div>
				              </div>
              			</div>
              		</div>
              	</form>
              </div>
            </div>
          </div>
        </div>
    	</div>
    </section>

    <?php if ($guestSearchDone): ?>
    <section class="ftco-section py-5 bg-white" id="search-results">
      <div class="container">
        <h3 class="mb-4">Available Trains</h3>
        <?php if (!empty($guestTrains)): ?>
          <div class="table-responsive">
            <table class="table table-bordered table-hover">
              <thead class="thead-dark">
                <tr>
                  <th>#</th>
                  <th>Train</th>
                  <th>Number</th>
                  <th>Route</th>
                  <th>Details</th>
                  <th>Fare</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php $gi = 0; foreach ($guestTrains as $gt): $gi++; ?>
                <tr>
                  <td><?php echo $gi; ?></td>
                  <td><?php echo e($gt['train_name']); ?></td>
                  <td><?php echo e($gt['train_number']); ?></td>
                  <td><?php echo e($gt['from_name']); ?> &rarr; <?php echo e($gt['to_name']); ?></td>
                  <td><?php echo e($gt['train_details']); ?></td>
                  <td>&#8377;<?php echo (int)$gt['trainstation_ticketprice']; ?></td>
                  <td>
                    <?php if (!empty($_SESSION['uid'])): ?>
                      <a href="User/Booking.php?tsid=<?php echo (int)$gt['trainstation_id']; ?>&date=<?php echo urlencode($_GET['travel_date'] ?? date('Y-m-d')); ?>" class="btn btn-sm btn-primary">Book Seat</a>
                    <?php else: ?>
                      <a href="Guest/Login.php" class="btn btn-sm btn-primary">Login to Book</a>
                    <?php endif; ?>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <div class="alert alert-info">No trains found for the selected route. Please try another station pair.</div>
        <?php endif; ?>
      </div>
    </section>
    <?php endif; ?>

    <section class="ftco-section bg-light">
    	<div class="container">
    		<div class="row">
    			<div class="col-md-4">
    				<div class="intro ftco-animate">
    					<h3><span>01</span> Ride the Rails, Your Way</h3>
    					<p>Skip the queues and plan your journey with ease. Our smart booking system lets you find train, choose seats, and book tickets in just a few clicks - fast, simple, and stress free </p>
    				</div>
    			</div>
    			<div class="col-md-4">
    				<div class="intro ftco-animate">
    					<h3><span>02</span> Easy, Secure, Relaible</h3>
    					<p>Find real-time schedules, compare fares, and enjoy secure payments with instant confirmation. Say goodbye to long lines and last-minute worries.</p>
    				</div>
    			</div>
    			<div class="col-md-4">
    				<div class="intro ftco-animate">
    					<h3><span>03</span> Travel Made Simple</h3>
    					<p>We’re here to make every journey smoother, with helpful support and trusted service you can count on. Start your trip with confidence at RailConnect.</p>
    				</div>
    			</div>
    		</div>
    	</div>
    </section>

    <section class="ftco-section">
    	<div class="container">
    		<div class="row justify-content-center mb-5 pb-3">
          <div class="col-md-7 heading-section text-center ftco-animate">
            <h2 class="mb-4">See our Train and Destinations</h2>
          </div>
        </div>
        <div class="row">
        	<div class="col-md-4 ftco-animate">
        		<a href="#" class="destination-entry img" style="background-image: url(./Assets/Templates/Main/images/Train2.jpg);">
        			<div class="text text-center">
        				<h3>Ernakulam Town</h3>
        			</div>
        		</a>
        	</div>
        	<div class="col-md-4 ftco-animate">
        		<a href="#" class="destination-entry img" style="background-image: url(./Assets/Templates/Main/images/Train4.jpg);">
        			<div class="text text-center">
        				<h3>Kollam Junction
						</h3>
        			</div>
        		</a>
        	</div>
        	<div class="col-md-4 ftco-animate">
        		<a href="#" class="destination-entry img" style="background-image: url(./Assets/Templates/Main/images/Train3.jpg);">
        			<div class="text text-center">
        				<h3>Kozhikode Main</h3>
        			</div>
        		</a>
        	</div>
        </div>
    	</div>
    </section>
		
		<section class="ftco-about d-md-flex">
    	<div class="one-half img" style="background-image: url(./Assets/Templates/Main/images/Train5.jpg);"></div>
    	<div class="one-half ftco-animate">
        <div class="heading-section ftco-animate ">
          <h2 class="mb-4">Indias Smartest way to book train tickets</h2>
        </div>
        <div>
  				<p><p>RailConnect isn’t just another train booking website — it’s your ultimate travel companion. Designed with simplicity, speed, and security in mind, RailConnect brings you a seamless way to search, compare, and book train tickets across India. Whether you're planning a quick getaway or a long journey, our platform offers real-time schedules, instant seat availability, and smooth booking in just a few clicks. Say goodbye to long queues and confusing portals — with RailConnect, your next destination is just a click away.</p>
  			</div>
    	</div>
    </section>

    <section class="ftco-section services-section bg-light">
      <div class="container">
        <div class="row d-flex">
          <div class="col-md-3 d-flex align-self-stretch ftco-animate">
            <div class="media block-6 services d-block">
              <div class="icon"><span class="flaticon-yatch"></span></div>
              <div class="media-body">
                <h3 class="heading mb-3">Special Activities</h3>
                <p>Discover unique onboard experiences and local adventures that turn every journey into a memorable trip.</p>              </div>
            </div>      
          </div>
          <div class="col-md-3 d-flex align-self-stretch ftco-animate">
            <div class="media block-6 services d-block">
              <div class="icon"><span class="flaticon-around"></span></div>
              <div class="media-body">
                <h3 class="heading mb-3">Travel Arrangements</h3>
                 <p>RailConnect offers complete travel solutions, from train bookings to hotels and local transport — all in one place.</p>              </div>
            </div>    
          </div>
          <div class="col-md-3 d-flex align-self-stretch ftco-animate">
            <div class="media block-6 services d-block">
              <div class="icon"><span class="flaticon-compass"></span></div>
              <div class="media-body">
                <h3 class="heading mb-3">Private Louge</h3>
                <p>Relax in comfort with access to premium private lounges at select stations, offering Wi-Fi, refreshments, and quiet space.</p>              </div>
            </div>      
          </div>
          <div class="col-md-3 d-flex align-self-stretch ftco-animate">
            <div class="media block-6 services d-block">
              <div class="icon"><span class="flaticon-map-of-roads"></span></div>
              <div class="media-body">
                <h3 class="heading mb-3">Location Stations</h3>
               <p>Easily book trains from thousands of local and regional stations across India, no matter where you start your journey.</p>              </div>
            </div>      
          </div>
        </div>
      </div>
    </section>
    
    <section class="ftco-section">
    	<div class="container">
				<div class="row justify-content-center mb-5 pb-3">
          <div class="col-md-7 heading-section text-center ftco-animate">
            <h2 class="mb-4">Explore The Most Booked Routes</h2>
          </div>
        </div>    		
    	</div>
    	<div class="container-fluid">
    		<div class="row">
    			<div class="col-sm col-md-6 col-lg ftco-animate">
    				<div class="destination">
    					<a href="#" class="img img-2 d-flex justify-content-center align-items-center" style="background-image: url(./Assets/Templates/Main/images/Train8.jpg);">
    						<div class="icon d-flex justify-content-center align-items-center">
    							<span class="icon-link"></span>
    						</div>
    					</a>
    					<div class="text p-3">
    						<div class="d-flex">
    							<div class="one">
		    						<h3><a href="#">Kasargod, Kozhikode Main</a></h3>
		    						<p class="rate">
		    							<i class="icon-star"></i>
		    							<i class="icon-star"></i>
		    							<i class="icon-star"></i>
		    							<i class="icon-star"></i>
		    							<i class="icon-star-o"></i>
		    							<span>9 Rating</span>
		    						</p>
	    						</div>
	    						<div class="two">
	    							<span class="price">₹1000</span>
    							</div>
    						</div>
    						<p>More than just a journey..its an experience through captivating scenery. Travel seamlesssly witj Railconnect.</p>
    						<p class="days"><span>2 hour 30 minutes</span></p>
    						<hr>
    						<p class="bottom-area d-flex">
    							<span><i class="icon-map-o"></i> Kasargod, Kerala</span> 
    							<span class="ml-auto"><a href="<?php echo !empty($_SESSION['uid']) ? 'User/TrainStation.php' : 'Guest/Login.php'; ?>">Discover</a></span>
    						</p>
    					</div>
    				</div>
    			</div>
    			<div class="col-sm col-md-6 col-lg ftco-animate">
    				<div class="destination d-md-flex flex-column-reverse">
    					<a href="#" class="img img-2 d-flex justify-content-center align-items-center" style="background-image: url(./Assets/Templates/Main/images/Train9.jpg);">
    						<div class="icon d-flex justify-content-center align-items-center">
    							<span class="icon-link"></span>
    						</div>
    					</a>
    					<div class="text p-3">
    						<div class="d-flex">
    							<div class="one">
		    						<h3><a href="#">Thiruvanavthapuram Central, Kollan Junction</a></h3>
		    						<p class="rate">
		    							<i class="icon-star"></i>
		    							<i class="icon-star"></i>
		    							<i class="icon-star"></i>
		    							<i class="icon-star"></i>
		    							<i class="icon-star-o"></i>
		    							<span>8 Rating</span>
		    						</p>
	    						</div>
	    						<div class="two">
	    							<span class="price">₹300</span>
    							</div>
    						</div>
    						<p>A short trip with long lasting views.Experience the beauty of cost with Railconnect.</p>
    						<p class="days"><span>1 hour</span></p>
    						<hr>
    						<p class="bottom-area d-flex">
    							<span><i class="icon-map-o"></i> Thiruvananthuparam, Kerala</span> 
    							<span class="ml-auto"><a href="<?php echo !empty($_SESSION['uid']) ? 'User/TrainStation.php' : 'Guest/Login.php'; ?>">Discover</a></span>
    						</p>
    					</div>
    				</div>
    			</div>
    			<div class="col-sm col-md-6 col-lg ftco-animate">
    				<div class="destination">
    					<a href="#" class="img img-2 d-flex justify-content-center align-items-center" style="background-image: url(./Assets/Templates/Main/images/Train6.jpg);">
    						<div class="icon d-flex justify-content-center align-items-center">
    							<span class="icon-link"></span>
    						</div>
    					</a>
    					<div class="text p-3">
    						<div class="d-flex">
    							<div class="one">
		    						<h3><a href="#">Kasargod, Mangaluru Central</a></h3>
		    						<p class="rate">
		    							<i class="icon-star"></i>
		    							<i class="icon-star"></i>
		    							<i class="icon-star"></i>
		    							<i class="icon-star"></i>
		    							<i class="icon-star-o"></i>
		    							<span>9 Rating</span>
		    						</p>
	    						</div>
	    						<div class="two">
	    							<span class="price">₹400</span>
    							</div>
    						</div>
    						<p>Where coastal serenity meets urban energy.Book your ride through paradise with Railconnect.</p>
    						<p class="days"><span>1 hour</span></p>
    						<hr>
    						<p class="bottom-area d-flex">
    							<span><i class="icon-map-o"></i> Kasargod, Kerala</span> 
    							<span class="ml-auto"><a href="<?php echo !empty($_SESSION['uid']) ? 'User/TrainStation.php' : 'Guest/Login.php'; ?>">Discover</a></span>
    						</p>
    					</div>
    				</div>
    			</div>
    			<div class="col-sm col-md-6 col-lg ftco-animate">
    				<div class="destination d-md-flex flex-column-reverse">
    					<a href="#" class="img img-2 d-flex justify-content-center align-items-center" style="background-image: url(./Assets/Templates/Main/images/aluva-1.jpg);">
    						<div class="icon d-flex justify-content-center align-items-center">
    							<span class="icon-link"></span>
    						</div>
    					</a>
    					<div class="text p-3">
    						<div class="d-flex">
    							<div class="one">
		    						<h3><a href="#">Aluva, Vadakara</a></h3>
		    						<p class="rate">
		    							<i class="icon-star"></i>
		    							<i class="icon-star"></i>
		    							<i class="icon-star"></i>
		    							<i class="icon-star"></i>
		    							<i class="icon-star-o"></i>
		    							<span>6 Rating</span>
		    						</p>
	    						</div>
	    						<div class="two">
	    							<span class="price">₹1200</span>
    							</div>
    						</div>
    						<p>Where rivers meet traditions.Ride through Kerala's soul with Railconnect.</p>
    						<p class="days"><span>3 hours</span></p>
    						<hr>
    						<p class="bottom-area d-flex">
    							<span><i class="icon-map-o"></i> Ernakulam, Kerala</span> 
    							<span class="ml-auto"><a href="<?php echo !empty($_SESSION['uid']) ? 'User/TrainStation.php' : 'Guest/Login.php'; ?>">Discover</a></span>
    						</p>
    					</div>
    				</div>
    			</div>
    		</div>
    	</div>
    </section>

    <section class="ftco-section ftco-counter img" id="section-counter" style="background-image: url(./Assets/Templates/Main/images/bg_1.jpg);" data-stellar-background-ratio="0.5">
    	<div class="container">
    		<div class="row justify-content-center">
    			<div class="col-md-10">
		    		<div class="row">
		          <div class="col-md-3 d-flex justify-content-center counter-wrap ftco-animate">
		            <div class="block-18 text-center">
		              <div class="text">
		                <strong class="number" data-number="100000">0</strong>
		                <span>Happy Customer</span>
		              </div>
		            </div>
		          </div>
		          <div class="col-md-3 d-flex justify-content-center counter-wrap ftco-animate">
		            <div class="block-18 text-center">
		              <div class="text">
		                <strong class="number" data-number="56400">0</strong>
		                <span>Ticket Sold Daily</span>
		              </div>
		            </div>
		          </div>
		          <div class="col-md-3 d-flex justify-content-center counter-wrap ftco-animate">
		            <div class="block-18 text-center">
		              <div class="text">
		                <strong class="number" data-number="870">0</strong>
		                <span>Trains</span>
		              </div>
		            </div>
		          </div>
		          <div class="col-md-3 d-flex justify-content-center counter-wrap ftco-animate">
		            <div class="block-18 text-center">
		              <div class="text">
		                <strong class="number" data-number="400">0</strong>
		                <span>Train Stations</span>
		              </div>
		            </div>
		          </div>
		        </div>
	        </div>
        </div>
    	</div>
    </section>


    <section class="ftco-section">
    	<div class="container">
				<div class="row justify-content-center mb-5 pb-3">
          <div class="col-md-7 heading-section text-center ftco-animate">
            <h2 class="mb-4"><strong>Recommended</strong> Trains</h2>
          </div>
        </div>    		
    	</div>
    	<div class="container-fluid">
    		<div class="row">
    			<div class="col-sm col-md-6 col-lg ftco-animate">
    				<div class="destination">
    					<a href="#" class="img img-2 d-flex justify-content-center align-items-center" style="background-image: url(./Assets/Templates/Main/images/Train5.jpg);">
    						<div class="icon d-flex justify-content-center align-items-center">
    							<span class="icon-link"></span>
    						</div>
    					</a>
    					<div class="text p-3">
    						<div class="d-flex">
    							<div class="one">
		    						<h3><a href="#">Mango Express</a></h3>
		    						<p class="rate">
		    							<i class="icon-star"></i>
		    							<i class="icon-star"></i>
		    							<i class="icon-star"></i>
		    							<i class="icon-star"></i>
		    							<i class="icon-star-o"></i>
		    							<span>8 Rating</span>
		    						</p>
	    						</div>
	    						<div class="two">
	    							<span class="price per-price">₹250<br><small>(SL)</small></span>
    							</div>
    						</div>
    						<p>Scenic coastal roads, Connects capital to coastal Karnataka</p>
    						<hr>
    						<p class="bottom-area d-flex">
    							<span><i class="icon-map-o"></i> Thiruvananthuparam, Kerala</span> 
    							<span class="ml-auto"><a href="<?php echo !empty($_SESSION['uid']) ? 'User/TrainStation.php' : 'Guest/Login.php'; ?>">Book Now</a></span>
    						</p>
    					</div>
    				</div>
    			</div>
    			<div class="col-sm col-md-6 col-lg ftco-animate">
    				<div class="destination d-md-flex flex-column-reverse">
    					<a href="#" class="img img-2 d-flex justify-content-center align-items-center" style="background-image: url(./Assets/Templates/Main/images/Train4.jpg);">
    						<div class="icon d-flex justify-content-center align-items-center">
    							<span class="icon-link"></span>
    						</div>
    					</a>
    					<div class="text p-3">
    						<div class="d-flex">
    							<div class="one">
		    						<h3><a href="#">Malabar Express</a></h3>
		    						<p class="rate">
		    							<i class="icon-star"></i>
		    							<i class="icon-star"></i>
		    							<i class="icon-star"></i>
		    							<i class="icon-star"></i>
		    							<i class="icon-star-o"></i>
		    							<span>8 Rating</span>
		    						</p>
	    						</div>
	    						<div class="two">
	    							<span class="price per-price">₹200<br><small>(SL)</small></span>
    							</div>
    						</div>
    						<p>Runs along the Malabar Coast, great for beach lovers</p>
    						<hr>
    						<p class="bottom-area d-flex">
    							<span><i class="icon-map-o"></i>Thiruvananthuparam, Kerala</span> 
    							<span class="ml-auto"><a href="<?php echo !empty($_SESSION['uid']) ? 'User/TrainStation.php' : 'Guest/Login.php'; ?>">Book Now</a></span>
    						</p>
    					</div>
    				</div>
    			</div>
    			<div class="col-sm col-md-6 col-lg ftco-animate">
    				<div class="destination">
    					<a href="#" class="img img-2 d-flex justify-content-center align-items-center" style="background-image: url(./Assets/Templates/Main/images/Train10.jpg);">
    						<div class="icon d-flex justify-content-center align-items-center">
    							<span class="icon-link"></span>
    						</div>
    					</a>
    					<div class="text p-3">
    						<div class="d-flex">
    							<div class="one">
		    						<h3><a href="#">Venad Express</a></h3>
		    						<p class="rate">
		    							<i class="icon-star"></i>
		    							<i class="icon-star"></i>
		    							<i class="icon-star"></i>
		    							<i class="icon-star"></i>
		    							<i class="icon-star-o"></i>
		    							<span>8 Rating</span>
		    						</p>
	    						</div>
	    						<div class="two">
	    							<span class="price per-price">₹100<br><small>(SL)</small></span>
    							</div>
    						</div>
    						<p>Short and scenic, ideal for back water destinations </p>
    						<hr>
    						<p class="bottom-area d-flex">
    							<span><i class="icon-map-o"></i>Thiruvananthuparam, Kerala</span> 
    							<span class="ml-auto"><a href="<?php echo !empty($_SESSION['uid']) ? 'User/TrainStation.php' : 'Guest/Login.php'; ?>">Book Now</a></span>
    						</p>
    					</div>
    				</div>
    			</div>
    			<div class="col-sm col-md-6 col-lg ftco-animate">
    				<div class="destination d-md-flex flex-column-reverse">
    					<a href="#" class="img img-2 d-flex justify-content-center align-items-center" style="background-image: url(./Assets/Templates/Main/images/Train11.jpg);">
    						<div class="icon d-flex justify-content-center align-items-center">
    							<span class="icon-link"></span>
    						</div>
    					</a>
    					<div class="text p-3">
    						<div class="d-flex">
    							<div class="one">
		    						<h3><a href="#">Ernad EXpress</a></h3>
		    						<p class="rate">
		    							<i class="icon-star"></i>
		    							<i class="icon-star"></i>
		    							<i class="icon-star"></i>
		    							<i class="icon-star"></i>
		    							<i class="icon-star-o"></i>
		    							<span>8 Rating</span>
		    						</p>
	    						</div>
	    						<div class="two">
	    							<span class="price per-price">₹150<br><small>(SL)</small></span>
    							</div>
    						</div>
    						<p>Connect central Kerala to Malabar, lush green views</p>
    						<hr>
    						<p class="bottom-area d-flex">
    							<span><i class="icon-map-o"></i> Ernakulam, Kerala</span> 
    							<span class="ml-auto"><a href="<?php echo !empty($_SESSION['uid']) ? 'User/TrainStation.php' : 'Guest/Login.php'; ?>">Book Now</a></span>
    						</p>
    					</div>
    				</div>
    			</div>
    			<div class="col-sm col-md-6 col-lg ftco-animate">
    				<div class="destination">
    					<a href="#" class="img img-2 d-flex justify-content-center align-items-center" style="background-image: url(./Assets/Templates/Main/images/Train12.jpg);">
    						<div class="icon d-flex justify-content-center align-items-center">
    							<span class="icon-link"></span>
    						</div>
    					</a>
    					<div class="text p-3">
    						<div class="d-flex">
    							<div class="one">
		    						<h3><a href="#">Parasuram EXpress</a></h3>
		    						<p class="rate">
		    							<i class="icon-star"></i>
		    							<i class="icon-star"></i>
		    							<i class="icon-star"></i>
		    							<i class="icon-star"></i>
		    							<i class="icon-star-o"></i>
		    							<span>8 Rating</span>
		    						</p>
	    						</div>
	    						<div class="two">
	    							<span class="price per-price">₹300<br><small>(SL)</small></span>
    							</div>
    						</div>
    						<p>Covers entire Kerala coast, highly popular</p>
    						<hr>
    						<p class="bottom-area d-flex">
    							<span><i class="icon-map-o"></i> Mangaluru, Karnataka</span> 
    							<span class="ml-auto"><a href="<?php echo !empty($_SESSION['uid']) ? 'User/TrainStation.php' : 'Guest/Login.php'; ?>">Book Now</a></span>
    						</p>
    					</div>
    				</div>
    			</div>
    		</div>
    	</div>
    </section>

    <section class="ftco-section testimony-section">
      <div class="container">
        <div class="row justify-content-center mb-5 pb-3">
          <div class="col-md-7 text-center heading-section heading-section-white ftco-animate">
            <h2 class="mb-4">Our satisfied customer says</h2>
            <p>At Railconnect, our greatest achievement is the trust and satisfication of our passangers, who experience perfect bend of comfort, efficiency, and relaibility in our journey.</p>
          </div>
        </div>
        <div class="row ftco-animate">
          <div class="col-md-12">
            <div class="carousel-testimony owl-carousel ftco-owl">
              <div class="item">
                <div class="testimony-wrap p-4 pb-5">
                  <div class="user-img mb-5" style="background-image: url(./Assets/Templates/Main/images/Jayadev.jpg)"> 
                    <span class="quote d-flex align-items-center justify-content-center">
                      <i class="icon-quote-left"></i>
                    </span> 
                  </div>
                   <div class="text">
                    <p class="mb-5">Excellent tracking..it was a great experience for me</p>
                    <p class="name">Jayadev Biju</p>
                    <span class="position">F1 Racer</span>
                  </div>
                </div>
              </div>
              <div class="item">
                <div class="testimony-wrap p-4 pb-5">
                  <div class="user-img mb-5" style="background-image: url(./Assets/Templates/Main/images/Binex.jpg)">
                    <span class="quote d-flex align-items-center justify-content-center">
                      <i class="icon-quote-left"></i>
                    </span>
                  </div>
                  <div class="text">
                    <p class="mb-5">It was a Good experience with RailConnect about my journey from kerala to Karnataka</p>
                    <p class="name">Binex</p>
                    <span class="position">Teacher</span>
                  </div>
                </div>
              </div>
              <div class="item">
                <div class="testimony-wrap p-4 pb-5">
                  <div class="user-img mb-5" style="background-image: url(./Assets/Templates/Main/images/Besto.jpg)">
                    <span class="quote d-flex align-items-center justify-content-center">
                      <i class="icon-quote-left"></i>
                    </span>
                  </div>
                  <div class="text">
                    <p class="mb-5">It was a Good experience for me and the live updates are very accurate </p>
                    <p class="name">Besto V.B</p>
                    <span class="position">Mallu Traveller</span>
                  </div>
                </div>
              </div>
              <div class="item">
                <div class="testimony-wrap p-4 pb-5">
                  <div class="user-img mb-5" style="background-image: url(./Assets/Templates/Main/images/Gou.jpg)">
                    <span class="quote d-flex align-items-center justify-content-center">
                      <i class="icon-quote-left"></i>
                    </span>
                  </div>
                  <div class="text">
                    <p class="mb-5">Excellent experience with RailConnect and it is userfriendly web application. </p>
                    <p class="name">Goutham Gopan</p>
                    <span class="position">Software Developer</span>
                  </div>
                </div>
              </div>
              <div class="item">
                <div class="testimony-wrap p-4 pb-5">
                  <div class="user-img mb-5" style="background-image: url(./Assets/Templates/Main/images/vinayak.jpg)">
                    <span class="quote d-flex align-items-center justify-content-center">
                      <i class="icon-quote-left"></i>
                    </span>
                  </div>
                  <div class="text">
                    <p class="mb-5">It was a smooth journey in the train..thankyou RailConnect</p>
                    <p class="name">Vinayak Suresh</p>
                    <span class="position">System Analyst</span>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- <section class="ftco-section">
    	<div class="container">
				<div class="row justify-content-center mb-5 pb-3">
          <div class="col-md-7 heading-section text-center ftco-animate">
            <h2 class="mb-4">Recommended Restaurants</h2>
          </div>
        </div>    		
    		<div class="row">
    			<div class="col-md-6 col-lg-3 ftco-animate">
    				<div class="destination">
    					<a href="#" class="img img-2 d-flex justify-content-center align-items-center" style="background-image: url(./Assets/Templates/Main/images/restaurant-1.jpg);">
    						<div class="icon d-flex justify-content-center align-items-center">
    							<span class="icon-link"></span>
    						</div>
    					</a>
    					<div class="text p-3">
    						<h3><a href="#">Luxury Restaurant</a></h3>
    						<p class="rate">
    							<i class="icon-star"></i>
    							<i class="icon-star"></i>
    							<i class="icon-star"></i>
    							<i class="icon-star"></i>
    							<i class="icon-star-o"></i>
    							<span>8 Rating</span>
    						</p>
    						<p>Far far away, behind the word mountains, far from the countries</p>
    						<hr>
    						<p class="bottom-area d-flex">
    							<span><i class="icon-map-o"></i> San Franciso, CA</span> 
    							<span class="ml-auto"><a href="<?php echo !empty($_SESSION['uid']) ? 'User/TrainStation.php' : 'Guest/Login.php'; ?>">Discover</a></span>
    						</p>
    					</div>
    				</div>
    			</div>
    			<div class="col-md-6 col-lg-3 ftco-animate">
    				<div class="destination d-md-flex flex-column-reverse">
    					<a href="#" class="img img-2 d-flex justify-content-center align-items-center" style="background-image: url(./Assets/Templates/Main/images/restaurant-2.jpg);">
    						<div class="icon d-flex justify-content-center align-items-center">
    							<span class="icon-link"></span>
    						</div>
    					</a>
    					<div class="text p-3">
    						<h3><a href="#">Luxury Restaurant</a></h3>
    						<p class="rate">
    							<i class="icon-star"></i>
    							<i class="icon-star"></i>
    							<i class="icon-star"></i>
    							<i class="icon-star"></i>
    							<i class="icon-star-o"></i>
    							<span>8 Rating</span>
    						</p>
    						<p>Far far away, behind the word mountains, far from the countries</p>
    						<hr>
    						<p class="bottom-area d-flex">
    							<span><i class="icon-map-o"></i> San Franciso, CA</span> 
    							<span class="ml-auto"><a href="<?php echo !empty($_SESSION['uid']) ? 'User/TrainStation.php' : 'Guest/Login.php'; ?>">Book Now</a></span>
    						</p>
    					</div>
    				</div>
    			</div>
    			<div class="col-md-6 col-lg-3 ftco-animate">
    				<div class="destination">
    					<a href="#" class="img img-2 d-flex justify-content-center align-items-center" style="background-image: url(./Assets/Templates/Main/images/restaurant-3.jpg);">
    						<div class="icon d-flex justify-content-center align-items-center">
    							<span class="icon-link"></span>
    						</div>
    					</a>
    					<div class="text p-3">
    						<h3><a href="#">Luxury Restaurant</a></h3>
    						<p class="rate">
    							<i class="icon-star"></i>
    							<i class="icon-star"></i>
    							<i class="icon-star"></i>
    							<i class="icon-star"></i>
    							<i class="icon-star-o"></i>
    							<span>8 Rating</span>
    						</p>
    						<p>Far far away, behind the word mountains, far from the countries</p>
    						<hr>
    						<p class="bottom-area d-flex">
    							<span><i class="icon-map-o"></i> San Franciso, CA</span> 
    							<span class="ml-auto"><a href="<?php echo !empty($_SESSION['uid']) ? 'User/TrainStation.php' : 'Guest/Login.php'; ?>">Book Now</a></span>
    						</p>
    					</div>
    				</div>
    			</div>
    			<div class="col-md-6 col-lg-3 ftco-animate">
    				<div class="destination d-md-flex flex-column-reverse">
    					<a href="#" class="img img-2 d-flex justify-content-center align-items-center" style="background-image: url(./Assets/Templates/Main/images/restaurant-4.jpg);">
    						<div class="icon d-flex justify-content-center align-items-center">
    							<span class="icon-link"></span>
    						</div>
    					</a>
    					<div class="text p-3">
    						<h3><a href="#">Luxury Restaurant</a></h3>
    						<p class="rate">
    							<i class="icon-star"></i>
    							<i class="icon-star"></i>
    							<i class="icon-star"></i>
    							<i class="icon-star"></i>
    							<i class="icon-star-o"></i>
    							<span>8 Rating</span>
    						</p>
    						<p>Far far away, behind the word mountains, far from the countries</p>
    						<hr>
    						<p class="bottom-area d-flex">
    							<span><i class="icon-map-o"></i> San Franciso, CA</span> 
    							<span class="ml-auto"><a href="<?php echo !empty($_SESSION['uid']) ? 'User/TrainStation.php' : 'Guest/Login.php'; ?>">Book Now</a></span>
    						</p>
    					</div>
    				</div>
    			</div>
    		</div>
    	</div>
    </section> -->

    <!-- <section class="ftco-section bg-light">
      <div class="container">
        <div class="row justify-content-center mb-5 pb-3">
          <div class="col-md-7 heading-section text-center ftco-animate">
            <h2><strong>Tips</strong> &amp; Articles</h2>
          </div>
        </div>
        <div class="row d-flex">
          <div class="col-md-4 d-flex ftco-animate">
            <div class="blog-entry align-self-stretch">
              <a href="blog-single.html" class="block-20" style="background-image: url(./Assets/Templates/Main/'images/image_1.jpg');">
              </a>
              <div class="text">
              	<span class="tag">Tips, Travel</span>
                <h3 class="heading mt-3"><a href="#">8 Best homestay in Philippines that you don't miss out</a></h3>
                <div class="meta mb-3">
                  <div><a href="#">October 3, 2018</a></div>
                  <div><a href="#">Admin</a></div>
                  <div><a href="#" class="meta-chat"><span class="icon-chat"></span> 3</a></div>
                </div>
              </div>
            </div>
          </div>
          <div class="col-md-4 d-flex ftco-animate">
            <div class="blog-entry align-self-stretch">
              <a href="blog-single.html" class="block-20" style="background-image: url(./Assets/Templates/Main/'images/image_2.jpg');">
              </a>
              <div class="text">
              	<span class="tag">Culture</span>
                <h3 class="heading mt-3"><a href="#">Even the all-powerful Pointing has no control about the blind texts</a></h3>
                <div class="meta mb-3">
                  <div><a href="#">October 3, 2018</a></div>
                  <div><a href="#">Admin</a></div>
                  <div><a href="#" class="meta-chat"><span class="icon-chat"></span> 3</a></div>
                </div>
              </div>
            </div>
          </div>
          <div class="col-md-4 d-flex ftco-animate">
            <div class="blog-entry align-self-stretch">
              <a href="blog-single.html" class="block-20" style="background-image: url(./Assets/Templates/Main/'images/image_3.jpg');">
              </a>
              <div class="text">
              	<span class="tag">Tips, Travel</span>
                <h3 class="heading mt-3"><a href="#">Even the all-powerful Pointing has no control about the blind texts</a></h3>
                <div class="meta mb-3">
                  <div><a href="#">October 3, 2018</a></div>
                  <div><a href="#">Admin</a></div>
                  <div><a href="#" class="meta-chat"><span class="icon-chat"></span> 3</a></div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section> -->
		
		<section class="ftco-section-parallax">
      <div class="parallax-img d-flex align-items-center">
        <div class="container">
          <div class="row d-flex justify-content-center">
            <div class="col-md-7 text-center heading-section heading-section-white ftco-animate">
              <h2>Join our RailConnect</h2>
              <p>Come and join our RailConnect community for a better communication and Updates</p>
              <div class="row d-flex justify-content-center mt-5">
                <div class="col-md-8">
                  <form action="#" class="subscribe-form">
                    <div class="form-group d-flex">
                      <input type="text" class="form-control" placeholder="Enter email address">
                      <input type="submit" value="Subscribe" class="submit px-3">
                    </div>
                  </form>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <footer class="ftco-footer ftco-bg-dark ftco-section">
      <div class="container">
        <div class="row mb-5">
          <div class="col-md">
            <div class="ftco-footer-widget mb-4">
              <h2 class="ftco-heading-2">RAILCONNECT</h2>
              <p>Fast, reliable railway ticket booking with interactive coach seat selection, instant digital payment, and printable e-tickets.</p>
            </div>
          </div>
          <div class="col-md">
            <div class="ftco-footer-widget mb-4 ml-md-4">
              <h2 class="ftco-heading-2">Quick Links</h2>
              <ul class="list-unstyled">
                <li><a href="Index.php" class="py-2 d-block">Home</a></li>
                <li><a href="Guest/Login.php" class="py-2 d-block">Passenger Login</a></li>
                <li><a href="Guest/UserRegistration.php" class="py-2 d-block">Create Account</a></li>
              </ul>
            </div>
          </div>
          <div class="col-md">
             <div class="ftco-footer-widget mb-4">
              <h2 class="ftco-heading-2">Services</h2>
              <ul class="list-unstyled">
                <li><a href="<?php echo !empty($_SESSION['uid']) ? 'User/TrainStation.php' : 'Guest/Login.php'; ?>" class="py-2 d-block">Train Search</a></li>
                <li><a href="<?php echo !empty($_SESSION['uid']) ? 'User/Booking.php' : 'Guest/Login.php'; ?>" class="py-2 d-block">Seat Selection</a></li>
                <li><a href="<?php echo !empty($_SESSION['uid']) ? 'User/Payment.php' : 'Guest/Login.php'; ?>" class="py-2 d-block">Online Payment</a></li>
              </ul>
            </div>
          </div>
          <div class="col-md">
            <div class="ftco-footer-widget mb-4">
            	<h2 class="ftco-heading-2">Contact</h2>
            	<div class="block-23 mb-3">
	              <ul>
	                <li><span class="icon icon-map-marker"></span><span class="text">RAILCONNECT Central Reservation Desk, Kochi, Kerala</span></li>
	                <li><a href="Guest/Login.php"><span class="icon icon-phone"></span><span class="text">24x7 Passenger Support</span></a></li>
	                <li><a href="Guest/Login.php"><span class="icon icon-envelope"></span><span class="text">support@railconnect.local</span></a></li>
	              </ul>
	            </div>
            </div>
          </div>
        </div>
        <div class="row">
          <div class="col-md-12 text-center">
            <p>&copy; <?php echo date('Y'); ?> RAILCONNECT — Railway Reservation System</p>
          </div>
        </div>
      </div>
    </footer>
    
  

  <!-- loader -->
  <div id="ftco-loader" class="show fullscreen"><svg class="circular" width="48px" height="48px"><circle class="path-bg" cx="24" cy="24" r="22" fill="none" stroke-width="4" stroke="#eeeeee"/><circle class="path" cx="24" cy="24" r="22" fill="none" stroke-width="4" stroke-miterlimit="10" stroke="#F96D00"/></svg></div>


  <script src="./Assets/Templates/Main/js/jquery.min.js"></script>
  <script src="./Assets/Templates/Main/js/jquery-migrate-3.0.1.min.js"></script>
  <script src="./Assets/Templates/Main/js/popper.min.js"></script>
  <script src="./Assets/Templates/Main/js/bootstrap.min.js"></script>
  <script src="./Assets/Templates/Main/js/jquery.easing.1.3.js"></script>
  <script src="./Assets/Templates/Main/js/jquery.waypoints.min.js"></script>
  <script src="./Assets/Templates/Main/js/jquery.stellar.min.js"></script>
  <script src="./Assets/Templates/Main/js/owl.carousel.min.js"></script>
  <script src="./Assets/Templates/Main/js/jquery.magnific-popup.min.js"></script>
  <script src="./Assets/Templates/Main/js/aos.js"></script>
  <script src="./Assets/Templates/Main/js/jquery.animateNumber.min.js"></script>
  <script src="./Assets/Templates/Main/js/bootstrap-datepicker.js"></script>
  <script src="./Assets/Templates/Main/js/jquery.timepicker.min.js"></script>
  <script src="./Assets/Templates/Main/js/scrollax.min.js"></script>
  <script src="./Assets/Templates/Main/js/main.js"></script>
    
  </body>
</html>