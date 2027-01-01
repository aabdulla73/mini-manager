# all.sh 34|35 : the whole suite on one version (ports and folders of the test machine)
cd "$(dirname "$0")"; v=$1; O=/root/t/v$v/ojs; F=/root/t/v$v/files; [ $v = 34 ] && { P=9100; T=0; C=9160; } || { P=9500; T=1; C=9560; }; D=f$v; L=/tmp/all$v; rm -rf $L /tmp/tc$v; mkdir -p $L
S() { n=$1; shift; "$@" > $L/$n.txt 2>&1; echo "== $n: $(grep -c BAD $L/$n.txt) BAD; $(tail -1 $L/$n.txt | cut -c1-160)"; }
OFF="mini:rdOn=0 mini:a11yOn=0 mini:highlightsOn=0 mini:crossrefCheckOn=0 mini:rorOn=0"
php set.php $O $OFF >/dev/null 2>&1; php seed.php $O clear >/dev/null 2>&1; php tc171.php $O >/dev/null 2>&1; sleep 3
S tc171 timeout 600 node tc171.js $P /tmp/tc$v $T "1 38 39 40"; php seed.php $O >/dev/null 2>&1; php refs.php $O >/dev/null 2>&1; sleep 3
sleep 2; S t1119b timeout 600 node t1119b.js $P $T $D $O $F; S t1120 env FAKECR=$C timeout 600 node t1120.js $P $T $D $O $F; php refs.php $O >/dev/null 2>&1; sleep 3
for t in tdesign tlook tfirst tpanel tmargin; do S $t timeout 600 node $t.js $P $T $D $O; done
S tunit php tunit1120.php $O; S tunit1110 php tunit1110.php $O
S t1110 env SIDS="$(php more.php $O)" timeout 500 node t1110.js $P $T $D $O; S t1110b timeout 300 node t1110b.js $P $T $O
S tunit120 php tunit120.php $O; PP=$((P+70)); S treport timeout 300 node treport.js $P $T $D $O $PP
S tstay timeout 590 node tstay.js $P $T $D $O
