<?php
include 'conf.php';
require_once __DIR__.'/period_report.php';
require_once __DIR__.'/schet_identity.php';
voovi_schet_authenticated_user();
try {
    $department=period_report_department(isset($_GET['orgn']) ? $_GET['orgn'] : '0');
} catch (InvalidArgumentException $error) {
    http_response_code(400);
    exit('Некорректный отдел');
}
setcookie('orgn',(string)$department,time()+60*60*24*30,'/',VOOVI_COOKIE_DOMAIN);
$months=period_report_month_names();
$shortMonths=array(1=>'Янв','Фев','Мар','Апр','Май','Июн','Июл','Авг','Сен','Окт','Ноя','Дек');
?>
<div class="period-heading">
    <h2>
        <svg class="period-icon" viewBox="0 0 24 24" aria-hidden="true">
            <rect x="3" y="5" width="18" height="16" rx="2"/>
            <path d="M7 3v4m10-4v4M3 10h18m-14 4h.1m4.9 0h.1m4.9 0h.1M7 17.5h.1m4.9 0h.1"/>
        </svg>
        Закрытие счетов по месяцам
    </h2>
    <div class="period-legend">
        <span class="period-closed">Закрыто</span>
        <span class="period-open">Есть остаток</span>
        <span class="period-no-bills-key">Нет счетов</span>
    </div>
</div>
<div class="period-calendar">
<?php foreach (range((int)date('Y'),2018) as $year):
    try { $report=period_report_load($year,$department,false); }
    catch (RuntimeException $error) { echo '<p>Не удалось загрузить показатели за '.$year.' год.</p>'; continue; }
    $progress=period_report_progress($report['totals']);
    $hasActive=$report['totals']['counts']['active']>0;
?>
<div class="period-year">
    <div class="period-line period-head" aria-hidden="true">
        <span>Год</span>
        <span>За год</span>
        <?php foreach ($months as $number=>$name): ?>
        <span><span class="period-full"><?php echo $name; ?></span><span class="period-short"><?php echo $shortMonths[$number]; ?></span></span>
        <?php endforeach; ?>
    </div>
    <div class="period-line period-values">
        <button type="button" class="period-toggle" id="periody<?php echo $year; ?>"
                aria-controls="periodtabl<?php echo $year; ?>" aria-expanded="false"
                aria-label="Движение счетов за <?php echo $year; ?> год">
            <svg class="period-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
            <?php echo $year; ?>
        </button>
        <div class="period-annual <?php echo $hasActive ? ($progress['closed'] ? 'period-closed' : 'period-open') : 'period-empty'; ?>"
             data-period-year="<?php echo $year; ?>" data-open="<?php echo $report['totals']['counts']['open']; ?>"
             title="Осталось счетов: <?php echo $report['totals']['counts']['open']; ?>">
            <span class="period-annual-label">За год</span>
            <?php echo $progress['text']; ?>
            <?php if ($hasActive): ?>
            <span class="period-track" aria-hidden="true"><span style="width:<?php echo str_replace(',','.',$progress['text']); ?>"></span></span>
            <?php endif; ?>
        </div>
        <?php for ($month=1;$month<=period_report_visible_months($report);++$month):
            $bucket=$report['months'][$month]; $progress=period_report_progress($bucket);
        ?>
        <div class="period-month <?php echo $bucket['counts']['active'] ? ($progress['closed'] ? 'period-closed' : 'period-open') : 'period-empty'; ?>"
             data-period-month="<?php echo $year.'-'.sprintf('%02d',$month); ?>" data-open="<?php echo $bucket['counts']['open']; ?>"
             title="<?php echo $months[$month].' '.$year.'. '.($bucket['counts']['active'] ? 'Осталось счетов: '.$bucket['counts']['open'] : $progress['text']); ?>"
             style="--period-color:<?php echo $progress['color']; ?>">
            <span class="period-month-label"><?php echo $shortMonths[$month]; ?></span>
            <?php if (!$bucket['counts']['total']): ?>
            <span class="period-no-bills" aria-hidden="true">—</span>
            <span class="period-sr"><?php echo $progress['text']; ?></span>
            <?php else: ?>
            <span><?php echo $progress['text']; ?></span>
            <?php endif; ?>
        </div>
        <?php endfor; ?>
    </div>
    <div class="period-details" id="periodtabl<?php echo $year; ?>" style="display:none"></div>
    <script>
    $('#periody<?php echo $year; ?>').off('click.period').on('click.period',function() {
        var target=$('#periodtabl<?php echo $year; ?>');
        var expanded=target.is(':visible');
        $(this).attr('aria-expanded',expanded ? 'false' : 'true');
        if (expanded) { target.hide(); return; }
        $('#modal-shadowkube,#kube').show(); target.show();
        $.ajax({type:'GET',url:'periodtabl.php',data:{orgn:<?php echo $department; ?>,y:<?php echo $year; ?>},
            success:function(html) {target.html(html);if(window.initPeriodTableDragScroll)window.initPeriodTableDragScroll();},
            error:function(){target.text('Не удалось загрузить таблицу. Повторите попытку.');},
            complete:function(){$('#modal-shadowkube,#kube').hide();}
        });
    });
    </script>
</div>
<?php endforeach; ?>
</div>
<script>
(function() {
    if (!window.initPeriodTableDragScroll) {
        window.initPeriodTableDragScroll = function() {
            function isInteractive(node) {
                while (node && node !== document && node.nodeType === 1) {
                    var tag = node.tagName ? node.tagName.toLowerCase() : '';
                    if (tag === 'a' || tag === 'input' || tag === 'textarea' || tag === 'select' || tag === 'button' || tag === 'label') {
                        return true;
                    }
                    node = node.parentNode;
                }
                return false;
            }

            var scrolls = document.querySelectorAll('.period-table-scroll');
            for (var i = 0; i < scrolls.length; i++) {
                (function(scroll) {
                    if (scroll.getAttribute('data-drag-scroll-ready') === '1') {
                        return;
                    }
                    scroll.setAttribute('data-drag-scroll-ready', '1');

                    var isDown = false;
                    var wasDragged = false;
                    var startX = 0;
                    var scrollLeft = 0;

                    scroll.addEventListener('mousedown', function(e) {
                        if (e.button !== 0 || isInteractive(e.target)) {
                            return;
                        }
                        isDown = true;
                        wasDragged = false;
                        startX = e.pageX;
                        scrollLeft = scroll.scrollLeft;
                        scroll.className += ' is-dragging';
                    });

                    function stopDrag() {
                        isDown = false;
                        scroll.className = scroll.className.replace(' is-dragging', '');
                    }

                    scroll.addEventListener('mouseleave', stopDrag);
                    scroll.addEventListener('mouseup', stopDrag);
                    scroll.addEventListener('mousemove', function(e) {
                        if (!isDown) {
                            return;
                        }
                        var walk = e.pageX - startX;
                        if (Math.abs(walk) > 3) {
                            wasDragged = true;
                            e.preventDefault();
                            scroll.scrollLeft = scrollLeft - walk;
                        }
                    });
                    scroll.addEventListener('click', function(e) {
                        if (!wasDragged) {
                            return;
                        }
                        e.preventDefault();
                        e.stopPropagation();
                        wasDragged = false;
                    }, true);
                })(scrolls[i]);
            }
        };
    }

    window.initPeriodTableDragScroll();
})();
</script>
