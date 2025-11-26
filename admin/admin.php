<?php
  session_start();

  require_once("../connect.php");
  date_default_timezone_set("Asia/Bangkok");
  $strDate = date('Y-m-d',strtotime("now"));
  $strDatex = date('Y-m-d H:i:s',strtotime("now"));
  $strYear = date('Y',strtotime("now"));
  
  
  if(@$_SESSION["no"]){
  
    $strSQL = "SELECT * FROM member WHERE no = '".$_SESSION["no"]."' AND admin='1'";
    
    $objQuery = $mysqli->query($strSQL);
    $objResult = mysqli_fetch_array($objQuery,MYSQLI_ASSOC);
    if($objResult){
      
    
      $no = $objResult["no"];
      $user_name = $objResult["username"];

    }else{

          unset($_SESSION["no"]);
          unset($_SESSION["username"]);
          unset($_SESSION["admin"]);
          session_unset();
          session_destroy();
          session_write_close();
          header("location:../index.php"); 
         exit();
    }


   }else{
          unset($_SESSION["no"]);
          unset($_SESSION["username"]);
          unset($_SESSION["admin"]);
          session_unset();
          session_destroy();
          session_write_close();
          header("location:../index.php"); 
         exit();
   }
   
   
  
  
  
?>


<!DOCTYPE html>
<html>
<head>
<title>Admin</title>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="https://www.w3schools.com/w3css/4/w3.css">
<link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Arial">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.2.1/jquery.min.js"></script>

<style>
html,body,h1,h2,h3,h4,h5 {font-family: "Arial", sans-serif}

/* The Modal (background) */
.modal {
  display: none; /* Hidden by default */
  position: fixed; /* Stay in place */
  z-index: 1; /* Sit on top */
  padding-top: 100px; /* Location of the box */
  left: 20%;
  top: 0;
  width: 80%; /* Full width */
  height: 100%; /* Full height */
  overflow: auto; /* Enable scroll if needed */
  background-color: rgb(0,0,0); /* Fallback color */
  background-color: rgba(0,0,0,0.4); /* Black w/ opacity */
}

/* Modal Content */
.modal-content {
  background-color: #fefefe;
  margin: auto;
  padding: 20px;
  border: 1px solid #888;
  width: 80%;
}

/* The Close Button */
.close {
  color: #aaaaaa;
  float: right;
  font-size: 28px;
  font-weight: bold;
}

.close:hover,
.close:focus {
  color: #000;
  text-decoration: none;
  cursor: pointer;
}

div.ex1 {
  background-color: lightblue;
  width: 100%;
  height: 800px;
  overflow: auto;
}

div.ex2 {
  background-color: lightgreen;
  width: 100%;
  height: 500px;
  overflow: auto;
}

div.ex3 {
  background-color: lightgrey;
  width: 100%;
  height: 500px;
  overflow: auto;
}

</style>
</head>
<body class="w3-light-grey">

<?php

    //จำนวนข้อมูลทั้งหมด
    $strSQLn2 = "SELECT no FROM rainfalldata";
    $objQueryn2 = $mysqli->query($strSQLn2);
    $nn2 = mysqli_num_rows($objQueryn2);

    //จำนวน station
    $strSQLn3 = "SELECT no FROM basestation";
    $objQueryn3 = $mysqli->query($strSQLn3);
    $nn3 = mysqli_num_rows($objQueryn3);

    //member
    $strSQLn4 = "SELECT no FROM member";
    $objQueryn4 = $mysqli->query($strSQLn4);
    $nn4 = mysqli_num_rows($objQueryn4);

   
    

  
?>

<!-- Top container -->
<div class="w3-bar w3-top w3-black w3-large" style="z-index:4">
  <button class="w3-bar-item w3-button w3-hide-large w3-hover-none w3-hover-text-light-grey" onclick="w3_open();"><i class="fa fa-bars"></i>  Menu</button>
  <span class="w3-bar-item w3-right">Welcome : <?php echo $user_name; ?></span>
</div>

<!-- Sidebar/menu -->
<nav class="w3-sidebar w3-collapse w3-white w3-animate-left" style="z-index:3;width:300px;" id="mySidebar"><br>
  <div class="w3-container w3-row">
    <div class="w3-col s4">
      <img src="https://www.w3schools.com/w3images/avatar2.png" class="w3-circle w3-margin-right" style="width:46px">
    </div>
    <div class="w3-col s8 w3-bar">
      <span>Welcome, <strong><?php echo $user_name; ?></strong></span><br>
      <a href="#" class="w3-bar-item w3-button"><i class="fa fa-envelope"></i></a>
      <a href="#" class="w3-bar-item w3-button"><i class="fa fa-user"></i></a>
      <a href="#" class="w3-bar-item w3-button"><i class="fa fa-cog"></i></a>
    </div>
  </div>
  <hr>
  <div class="w3-container">
    <h5>Dashboard</h5>
  </div>
  <div class="w3-bar-block">
    <a href="#" class="w3-bar-item w3-button w3-padding-16 w3-hide-large w3-dark-grey w3-hover-black" onclick="w3_close()" title="close menu"><i class="fa fa-remove fa-fw"></i>  Close Menu</a>
    <a href="#" class="w3-bar-item w3-button w3-padding w3-blue"><i class="fa fa-users fa-fw"></i>  Overview</a>
    <a href="#" onclick="show_model4();" class="w3-bar-item w3-button w3-padding"><i class="fa fa-map-marker fa-fw"></i> Add Station</a>
    <a href="#" onclick="show_model3();" class="w3-bar-item w3-button w3-padding"><i class="fa fa-address-book fa-fw"></i> Add member</a>
    <a href="exportData.php" onclick="" class="w3-bar-item w3-button w3-padding"><i class="fa fa-share fa-fw"></i> Export Database</a>
    <a href="admin_logout.php" class="w3-bar-item w3-button w3-padding w3-orange"><i class="fa fa-users fa-fw"></i>  ออกจากระบบ</a>
    
    <br><br>
  </div>
</nav>


<!-- Overlay effect when opening sidebar on small screens -->
<div class="w3-overlay w3-hide-large w3-animate-opacity" onclick="w3_close()" style="cursor:pointer" title="close side menu" id="myOverlay"></div>

<!-- !PAGE CONTENT! -->
<div class="w3-main" style="margin-left:300px;margin-top:43px;">

  <!-- Header -->
  <header class="w3-container" style="padding-top:22px">
    <h5><b><i class="fa fa-dashboard"></i> Admin Dashboard</b></h5>
  </header>

  <div class="w3-row-padding w3-margin-bottom">
    <div class="w3-quarter">
      <div class="w3-container w3-red w3-padding-16">
        <div class="w3-left"><i class="fa fa-tint w3-xxxlarge"></i></div>
        <div class="w3-right">
          <h3><?php echo number_format($nn2); ?></h3>
        </div>
        <div class="w3-clear"></div>
        <h4>จำนวนข้อมูลทั้งหมด</h4>
      </div>
    </div>

    <div class="w3-quarter">
      <div class="w3-container w3-green w3-padding-16">
        <div class="w3-left"><i class="fa fa-map-marker w3-xxxlarge"></i></div>
        <div class="w3-right">
          <h3><?php echo number_format($nn3); ?></h3>
        </div>
        <div class="w3-clear"></div>
        <h4>Station</h4>
      </div>
    </div>

    <div class="w3-quarter">
      <div class="w3-container w3-teal w3-padding-16">
        <div class="w3-left"><i class="fa fa-user-circle-o w3-xxxlarge"></i></div>
        <div class="w3-right">
          <h3><?php echo number_format($nn4); ?></h3>
        </div>
        <div class="w3-clear"></div>
        <h4>Member</h4>
      </div>
    </div>
      
  </div>

  <div class="w3-container">
    <h5><b>Station</b></h5>
    <table class="w3-table w3-striped w3-bordered w3-border w3-hoverable w3-white ">
      <tr class="w3-green">
        <th>No</th>
        <th>Station Name</th>
        <th>Station Code</th>
        <th>Create By</th>
        <th>Status</th>
        <th>ลบ</th>
     </tr>
     <?php
         $strSQLAS = "SELECT * FROM basestation";
         $objQueryAS = $mysqli->query($strSQLAS);
         $no_station = 1;
         while($objResultAS = mysqli_fetch_array($objQueryAS,MYSQLI_ASSOC)){

             
             if($objResultAS["status"] == "1"){
                 $status_status = "Show";
             }else{
                 $status_status = "hide";
             }
             
             $noS = "'".$objResultAS["no"]."'";
             $noS2 = "'".$objResultAS["no"]."','".$objResultAS["status"]."'";

             echo '<tr>
                    <td>'.$no_station.'</td>
                    <td>'.$objResultAS["station_name"].'</td>
                    <td>'.$objResultAS["station_code"].'</td>
                    <td>'.$objResultAS["record_by"].'</td>
                    <td><button onclick="update_basestation_status('.$noS2.');" class="w3-button w3-white w3-border w3-border-blue w3-round-large">'.$status_status.'</button></td>
                    <td><button onclick="del_status('.$noS.');" class="w3-button w3-white w3-border w3-border-red w3-round-large">ลบ</button></td>
                  </tr>';

            $no_station = $no_station+1;

         }

     ?>
      
      
    </table>
    <br>
    <button class="w3-button w3-dark-grey">More   <i class="fa fa-arrow-right"></i></button>
  </div>
  <hr>

  <div class="w3-container">
    <h5><b>Rainfall List last 100 data</b></h5>

   <!--
    <div class="w3-row w3-section">
      <div class="w3-col" style="width:50px"><i class="w3-xxlarge fa fa-filter"></i></div>
        <div class="w3-rest">
          <input class="w3-input w3-border" id="search" type="text" placeholder="Filter" name="search">
        </div>
    </div>
  -->

    <div class="ex1">
    <table class="w3-table w3-striped w3-bordered w3-border w3-hoverable w3-white " id="table">
      <tr class="w3-red">
        <th>Date</th>
        <th>ค่าที่วัดได้</th>
        <th>Location</th>
        <th>ผู้บันทึก</th>
        <th>แก้ไข</th>
        <th>ลบ</th>
     </tr>
     <?php
         $strSQLA = "SELECT * FROM rainfalldata ORDER BY date_record DESC limit 100";
         $objQueryA = $mysqli->query($strSQLA);
         while($objResultA = mysqli_fetch_array($objQueryA,MYSQLI_ASSOC)){
             
             if($objResultA["location"] == "1"){
                $location = "Hongsa Camp";
             }else{
                $location = "Coal Stockyard";
             }

             $no = "'".$objResultA["no"]."'";

            
            
             echo '<tr>
                    <td>'.$objResultA["date_record"].'</td>
                    <td>'.$objResultA["measure"].'</td>
                    <td>'.$location.'</td>
                    <td>'.$objResultA["user"].'</td>
                    <td><button onclick="show_model1('.$no.');" class="w3-button w3-white w3-border w3-border-blue w3-round-large">แก้ไข</button></td>
                    <td><button onclick="del_rainfall('.$no.');" class="w3-button w3-white w3-border w3-border-red w3-round-large">ลบ</button></td>
                  </tr>';

         }

     ?>
      
      
    </table>
    </div>
    <br>
    <button class="w3-button w3-dark-grey">More   <i class="fa fa-arrow-right"></i></button>
  </div>
  <hr>


  <div class="w3-container">
    <h5><b>Member</b></h5>
    <div class="ex2">
    <table class="w3-table w3-striped w3-bordered w3-border w3-hoverable w3-white ">
      <tr class="w3-orange">
        <th>username</th>
        <th>password</th>
        <th>division</th>
        <th>status</th>
        <th>แก้ไข</th>
        <th>ลบ</th>
     </tr>

      <?php
         $strSQLB = "SELECT * FROM member";
         $objQueryB = $mysqli->query($strSQLB);
         while($objResultB = mysqli_fetch_array($objQueryB,MYSQLI_ASSOC)){

             if($objResultB["admin"]=="1"){
               $admin_label = "Admin";
             }else{
               $admin_label = "User";
             }

             $no2 = "'".$objResultB["no"]."'";

             echo '<tr>
                    <td>'.$objResultB["username"].'</td>
                    <td>'.$objResultB["password"].'</td>
                    <td>'.$objResultB["devision"].'</td>
                    <td>'.$admin_label.'</td>
                    <td><button onclick="show_model2('.$no2.');" class="w3-button w3-white w3-border w3-border-blue w3-round-large">แก้ไข</button></td>
                    <td><button onclick="del_member('.$no2.');" class="w3-button w3-white w3-border w3-border-red w3-round-large">ลบ</button></td>
                  </tr>';
         }

     ?>

    </table></div><br>
  </div>
  <hr>

  <!-- Footer -->
  <footer class="w3-container w3-padding-16 w3-dark-grey">
    <h4>Rainfall Data</h4>
  </footer>

  <!-- End page content -->
</div>




<!-- show ปริมาณน้ำฝน-->
<div id="id01" class="w3-modal">
    <div class="w3-modal-content w3-card-4 w3-animate-zoom" style="width:70%">

      <div class="w3-center"><br>
        <span onclick="closemodal1();" class="w3-button w3-xlarge w3-hover-red w3-display-topright" title="Close Modal">&times;</span>
      </div>
      <div id="divshow"></div>
      <div class="w3-container w3-border-top w3-padding-16 w3-light-grey">
        <button onclick="closemodal1();" type="button" class="w3-button w3-red">Cancel</button>
      </div>

    </div>
  </div>
<!-- show ปริมาณน้ำฝน-->


<script type="text/javascript">

    function show_model1(no_value){
      show_item(no_value);
      document.getElementById('id01').style.display='block';
    }


  function show_item(str) {
        var xmlhttp = new XMLHttpRequest();
        xmlhttp.onreadystatechange = function() {
          if (this.readyState == 4 && this.status == 200) {
            document.getElementById("divshow").innerHTML = this.responseText;
          }
        };
        xmlhttp.open("GET","script_edit.php?q="+str,true);
        xmlhttp.send();
  }

  function closemodal1(){
     document.getElementById('id01').style.display='none';
  }
</script>


<script type="text/javascript">
  function del_rainfall(no){
      let text = "ต้องการที่จะลบใช่ไหม ?.";
      if (confirm(text) == true) {
        window.location = "admin_action.php?type=11&no="+no;
      } 
  }
</script>




<!-- show member-->
<div id="id02" class="w3-modal">
    <div class="w3-modal-content w3-card-4 w3-animate-zoom" style="width:70%">

      <div class="w3-center"><br>
        <span onclick="closemodal2();" class="w3-button w3-xlarge w3-hover-red w3-display-topright" title="Close Modal">&times;</span>
      </div>
      <div id="divshow2"></div>
      <div class="w3-container w3-border-top w3-padding-16 w3-light-grey">
        <button onclick="closemodal2();" type="button" class="w3-button w3-red">Cancel</button>
      </div>

    </div>
  </div>
<!-- show member-->

<script type="text/javascript">

    function show_model2(no_value){
      show_item2(no_value);
      document.getElementById('id02').style.display='block';
    }


  function show_item2(str) {
        var xmlhttp = new XMLHttpRequest();
        xmlhttp.onreadystatechange = function() {
          if (this.readyState == 4 && this.status == 200) {
            document.getElementById("divshow2").innerHTML = this.responseText;
          }
        };
        xmlhttp.open("GET","script_edit2.php?q="+str,true);
        xmlhttp.send();
  }

  function closemodal2(){
     document.getElementById('id02').style.display='none';
  }
</script>


<script type="text/javascript">
  function del_member(no){
      let text = "ต้องการที่จะลบใช่ไหม ?.";
      if (confirm(text) == true) {
        window.location = "admin_action.php?type=21&no="+no;
      } 
  }
</script>


<!-- add member -->

<div id="id03" class="w3-modal">
    <div class="w3-modal-content w3-card-4 w3-animate-zoom" style="max-width:600px">

      <div class="w3-center"><br>
        <span onclick="closemodal3();" class="w3-button w3-xlarge w3-hover-red w3-display-topright" title="Close Modal">&times;</span>
      </div>

      <form class="w3-container" action="admin_action.php" method="POST" name="frm1" id="frm1" enctype="multipart/form-data">
        <input type="hidden" name="type" value="30">
        <div class="w3-section">
          <label><h3> >>>> เพิ่ม member</h3></label>
            <div class="w3-row-padding">
              <div class="w3-half">
                <label><b>Username</b></label>
                <input class="w3-input w3-border" type="text" name="username" id="username" required>
              </div>
              <div class="w3-half">
                <label><b>Password</b></label>
                <input class="w3-input w3-border" type="text" name="password" id="password" required>
              </div>
            </div>
            <br>
           <div class="w3-row-padding">
            <div class="w3-half">
              <label><b>Division</b></label>
              <input class="w3-input w3-border" type="text" name="division" id="division" required>
            </div>
            <div class="w3-half">
              <label><b>Status</b></label><br>
              <select name="user_admin" id="user_admin" required>
                <option value="">====== เลือก Status =======</option>
                <option value="1">Admin</option>
                <option value="0">User</option>
              </select>
            </div>
          </div>
          <br>
          <br>
          <button class="w3-button w3-block w3-indigo w3-section w3-padding" type="submit">เพิ่ม</button> 
        </div>
      </form>

      <div class="w3-container w3-border-top w3-padding-16 w3-light-grey">
        <button onclick="closemodal3();" type="button" class="w3-button w3-red">Cancel</button>
      </div>

    </div>
  </div>

  <script type="text/javascript">
    function show_model3(){
      document.getElementById('id03').style.display='block';
    }

    function closemodal3() {
       document.getElementById('username').value = "";
       document.getElementById('password').value = "";
       document.getElementById('division').value = "";
       document.getElementById('id03').style.display='none';
    }
  </script>

<!-- add member -->


<!-- add station -->

<div id="id04" class="w3-modal">
    <div class="w3-modal-content w3-card-4 w3-animate-zoom" style="max-width:600px">

      <div class="w3-center"><br>
        <span onclick="closemodal4();" class="w3-button w3-xlarge w3-hover-red w3-display-topright" title="Close Modal">&times;</span>
      </div>

      <form class="w3-container" action="admin_action.php" method="POST" name="frm4" id="frm4" enctype="multipart/form-data">
        <input type="hidden" name="type" value="40">
        <div class="w3-section">
          <label><h3> >>>> เพิ่ม Station</h3></label>
            <div class="w3-row-padding">
              <div class="w3-half">
                <label><b>Station Name</b></label>
                <input class="w3-input w3-border" type="text" name="station_name" id="station_name" placeholder="Hongsa camp" required>
              </div>
              <div class="w3-half">
                <label><b>Station Code *ห้ามซ้ำกับที่เคยตั้งไว้</b></label>
                <input class="w3-input w3-border" type="number" name="station_code" id="station_code" placeholder="1" required>
              </div>
            </div>
          <br>
          <br>
          <button class="w3-button w3-block w3-indigo w3-section w3-padding" type="submit">เพิ่ม</button> 
        </div>
      </form>

      <div class="w3-container w3-border-top w3-padding-16 w3-light-grey">
        <button onclick="closemodal4();" type="button" class="w3-button w3-red">Cancel</button>
      </div>

    </div>
  </div>

  <script type="text/javascript">
    function show_model4(){
      document.getElementById('id04').style.display='block';
    }

    function closemodal4() {
       document.getElementById('station_name').value = "";
       document.getElementById('station_code').value = "";
       document.getElementById('id04').style.display='none';
    }
  </script>

<!-- add station -->



<!--- Del status + update status-->
<script type="text/javascript">

  function del_status(no){
      let text = "ต้องการที่จะลบใช่ไหม ?.";
      if (confirm(text) == true) {
        window.location = "admin_action.php?type=41&no="+no;
      } 
  }

  function update_basestation_status(no,status){
      let text = "ต้องการที่จะอัพเดทใช่ไหม ?.";
      if (confirm(text) == true) {
        window.location = "admin_action.php?type=42&no="+no+"&status="+status;
      } 
  }

  
</script>

<!--- Del status + update status-->



<script>
// Get the Sidebar
var mySidebar = document.getElementById("mySidebar");

// Get the DIV with overlay effect
var overlayBg = document.getElementById("myOverlay");

// Toggle between showing and hiding the sidebar, and add overlay effect
function w3_open() {
  if (mySidebar.style.display === 'block') {
    mySidebar.style.display = 'none';
    overlayBg.style.display = "none";
  } else {
    mySidebar.style.display = 'block';
    overlayBg.style.display = "block";
  }
}

// Close the sidebar with the close button
function w3_close() {
  mySidebar.style.display = "none";
  overlayBg.style.display = "none";
}

</script>


<script type="text/javascript">
   $(document).ready(function() {
            $('#search').off('keyup');
            $('#search').on('keyup', function() {
                // Your search term, the value of the input
                var searchTerm = $('#search').val();
                // table rows, array
                var tr = [];

                // Loop through all TD elements
                $('#table').find('td').each(function() {
                    var value = $(this).html();
                    // if value contains searchterm, add these rows to the array
                    if (value.includes(searchTerm)) {
                        tr.push($(this).closest('tr'));

                    }
                });

                // If search is empty, show all rows
                if ( searchTerm == '') {
                    $('tr').show();
                } else {
                    // Else, hide all rows except those added to the array
                    $('tr').not('thead tr').hide();
                    tr.forEach(function(el) {
                        el.show();
                    });
                }
            });
        });

 </script>


</body>
</html>
