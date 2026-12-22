<?php
$submit="";
if(isset($_POST["btn_submit"]))
{
	$name1=$_POST["txt_fname"];
	$name2=$_POST["txt_lname"];
	$gender=$_POST["radio"];
	$dept=$_POST["txt_select"];
	$mark1=$_POST["txt_mark1"];
	$mark2=$_POST["txt_mark2"];
	$mark3=$_POST["txt_mark3"];
}
	
	
?>

<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<title>Untitled Document</title>
</head>

<body>
<form id="form1" name="form1" method="post" action="">
  <table width="200" border="1">
    <tr>
      <td>First Name</td>
      <td><label for="txt_fname"></label>
      <input type="text" name="txt_fname" id="txt_fname" /></td>
    </tr>
    <tr>
      <td>Last Name</td>
      <td><label for="txt_lname"></label>
      <input type="text" name="txt_lname" id="txt_lname" /></td>
    </tr>
    <tr>
      <td>Gender</td>
      <td><input type="radio" name="radio" id="txt_gen_male" value="Male" />
      Male 
        <input type="radio" name="radio" id="txt_gen_female" value="Female" />
      <label for="txt_gen_female">Female</label></td>
    </tr>
    <tr>
      <td>Department</td>
      <td><label for="Select"></label>
        <select name="txt_select" id="txt_select">
          <option>Computer science</option>
          <option>BCA</option>
          <option>Bcom</option>
          <option>Bsc</option>
      </select></td>
    </tr>
    <tr>
      <td>Mark1</td>
      <td><label for="txt_mark1"></label>
      <input type="text" name="txt_mark1" id="txt_mark1" /></td>
    </tr>
    <tr>
      <td>Mark2</td>
      <td><label for="txt_mark2"></label>
      <input type="text" name="txt_mark2" id="txt_mark2" /></td>
    </tr>
    <tr>
      <td>Mark3</td>
      <td><label for="txt_mark3"></label>
      <input type="text" name="txt_mark3" id="txt_mark3" /></td>
    </tr>
    <tr>
      <td colspan="2" align="center"><input type="submit" name="btn_submit" id="btn_submit" value="Submit" /></td>
    </tr>
  </table>
</form>


</html>