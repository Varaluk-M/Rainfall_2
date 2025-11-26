
<script>
window.onload = function () {
    var chart1 = new CanvasJS.Chart("chartContainer1", {
        animationEnabled: true,
        title:{
            text: "Rainfall Measurement"
        },
        axisX: {
            title: "Time",
            valueFormatString: "HH:mm"
        },
        axisY: {
            title: "Measurement (mm)",
            suffix: " mm"
        },
        legend:{
            cursor: "pointer",
            fontSize: 18,
            itemclick: toggleDataSeries
        },
        toolTip:{
            shared: true
        },
        data: [{
            name: "Measurement (mm)",
            type: "spline",
            yValueFormatString: "#0.00 mm",
            showInLegend: true,
            dataPoints: <?php echo json_encode($datapoint2, JSON_NUMERIC_CHECK); ?>
        }]
    });
    chart1.render();

    function toggleDataSeries(e){
        if (typeof(e.dataSeries.visible) === "undefined" || e.dataSeries.visible) {
            e.dataSeries.visible = false;
        } else {
            e.dataSeries.visible = true;
        }
        chart1.render();
    }
}
</script>

<div id="chartContainer1" style="height: 300px; width: 100%;"></div>
<script src="https://cdn.canvasjs.com/canvasjs.min.js"></script>
