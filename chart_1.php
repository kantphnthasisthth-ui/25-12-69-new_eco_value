<?php include("config.php");?>
<!DOCTYPE HTML>
<html>
<head>
<meta charset="UTF-8">
<script>
    <?php
    $total_buy = (float)($conn->query("SELECT SUM(total) FROM buy_log")->fetchColumn() ?? 0);
    $total_sell = (float)($conn->query("SELECT SUM(total) FROM sell_log")->fetchColumn() ?? 0);
    $total_cost = (float)($conn->query("SELECT SUM(cost) FROM sell_log")->fetchColumn() ?? 0);
    $total_profit = (float)($conn->query("SELECT SUM(profit) FROM sell_log")->fetchColumn() ?? 0);
    $total_weight = (float)($conn->query("SELECT SUM(weight) FROM sell_log")->fetchColumn() ?? 0);

    $dataPoints = array(
        array("label" => "x", "y" => "$total_buy"),
        array("label" => "x", "y" => "$total_sell"),
        array("label" => "x", "y" => "$total_cost"),
        array("label" => "x", "y" => "$total_profit"),
        array("label" => "x", "y" => "$total_weight"),
    );
    ?>
window.onload = function() {

var chart = new CanvasJS.Chart("chartContainer", {
	theme: "light2", // "light1", "light2", "dark1", "dark2"
	exportEnabled: true,
	animationEnabled: true,
	title: {
		text: "Desktop Browser Market Share in 2016"
	},
	data: [{
		type: "pie",
		startAngle: 25,
		toolTipContent: "<b>{label}</b>: {y}%",
		showInLegend: "true",
		legendText: "{label}",
		indexLabelFontSize: 16,
		indexLabel: "{label} - {y}%",
		dataPoints: <?php echo json_encode($dataPoints, JSON_NUMERIC_CHECK);?>
	}]
});
chart.render();

}
</script>
</head>
<body>
<div id="chartContainer" style="height: 370px; max-width: 920px; margin: 0px auto;"></div>
<script src="library/canvasjs.min.js"></script>
</body>
</html>
