<script>
    const data = @json($data);

    function pieChart(type)
    {
        const data = @json($data['pie']['expense']);
        const chartDom = document.getElementById('chart-' + type);
        const myChart = echarts.init(chartDom);
        const option = {
            title: {
                text: data[type]['title'] ? data[type]['title'] : 'صورت وضعیت هزینه‌های ساختمان',
                subtext: data[type]['sub-title'] ? data[type]['sub-title'] : '',
                left: 'center',
                textStyle: {
                    fontFamily: 'IRANSansXV,"Iran Sans","Segoe UI",Arial,Tahoma'
                },
                subtextStyle: {
                    fontFamily: 'IRANSansXV,"Iran Sans","Segoe UI",Arial,Tahoma',
                    fontSize: 14
                }
            },
            tooltip: {
                trigger: 'item',
                textStyle: {
                    fontFamily: 'IRANSansXV,"Iran Sans","Segoe UI",Arial,Tahoma'
                },
                formatter: "{b}: {d}%",
            },
            legend: {
                orient: 'vertical',
                left: 'right',
                top: 'bottom',
                textStyle: {
                    fontFamily: 'IRANSansXV,"Iran Sans","Segoe UI",Arial,Tahoma',
                    fontSize: 12
                }
            },
            series: [
                {
                    type: 'pie',
                    radius: ['10%', '70%'],
                    center: ['50%', '45%'],
                    //roseType: 'area',
                    label: {
                        normal: {
                            //position: 'outside',
                            distanceToLabelLine: 5,
                            bleedMargin: 10,
                            textStyle: {
                                fontFamily: 'IRANSansXV,"Iran Sans","Segoe UI",Arial,Tahoma',
                                fontSize: 12
                            }
                        }
                    },
                    itemStyle: {
                        borderRadius: 8
                    },
                    data: data[type]['data'],
                    emphasis: {
                        itemStyle: {
                            shadowBlur: 10,
                            shadowOffsetX: 0,
                            shadowColor: 'rgba(0, 0, 0, 0.5)'
                        }
                    }
                }
            ]
        };

        myChart.setOption(option);
        return myChart;
    }

    var chart = [];
    setTimeout(() => {
        chart[0] = pieChart('byCategory');
        chart[1] = pieChart('byIncome');
        console.log(chart);
    }, 300);

    window.onresize = function () {
        if (!chart.length) return;
        chart[0].resize();
        chart[1].resize();
    };
</script>