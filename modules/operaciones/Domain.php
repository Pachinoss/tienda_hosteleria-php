<?php
declare(strict_types=1);
require_once __DIR__ . '/Store.php';

final class OperacionesError extends RuntimeException {
    public function __construct(string $message, public int $status = 422) { parent::__construct($message); }
}


final class OperacionesDomain {
    private const ROLES = ['gerente','sala','cocina','barra','caja'];
    private const PERMISSIONS = [
        'staff.save'=>['gerente'], 'role.save'=>['gerente'], 'product.save'=>['gerente'], 'settings.save'=>['gerente'],
        'stock.save'=>['gerente'], 'stock.adjust'=>['gerente','cocina'], 'slot.save'=>['gerente'],
        'service.open'=>['gerente','sala','caja'], 'service.rotate'=>['gerente','sala'],
        'line.state'=>['gerente','sala','cocina','barra'], 'line.cancel'=>['gerente'],
        'notice.state'=>['gerente','sala','caja'], 'pay'=>['gerente','caja'], 'refund'=>['gerente'],
        'customer.create'=>['gerente','caja'], 'reward.redeem'=>['gerente','caja'],
        'pickup.state'=>['gerente','sala','caja'],
    ];
    public function __construct(public OperacionesStore $store) {}
    public static function id(): string { return bin2hex(random_bytes(16)); }
    private function required(string $kind, string $id): array {
        $v = $this->store->get($kind,$id); if (!$v) throw new OperacionesError('El registro ya no existe.',404); return $v;
    }
    public function actor(array $session): array {
        if (($session['logueado'] ?? false) !== true) throw new OperacionesError('Accede de nuevo a gestión.',401);
        if (!empty($session['qr_staff'])) {
            $u = $this->required('staff',(string)$session['qr_staff']);
            if (!$u['active'] || ($session['qr_auth_version'] ?? 0) !== $u['auth_version']) throw new OperacionesError('La sesión ha sido revocada.',401);
            $role=$u['role']; $roleName=$role;
            if (!in_array($role,self::ROLES,true)) {
                $definition=$this->required('role',$role);
                if (!$definition['active'] || ($session['qr_role_version'] ?? 0)!==$definition['version']) throw new OperacionesError('El rol ha cambiado. Vuelve a iniciar sesión.',401);
                $role=$definition['base']; $roleName=$definition['name'];
            }
            return ['id'=>$u['id'],'role'=>$role,'role_name'=>$roleName,'name'=>$u['name']];
        }
        return ['id'=>'propietario','role'=>'gerente','name'=>'Propietario'];
    }
    public function login(string $user, string $password): ?array {
        foreach ($this->store->all('staff') as $u) if ($u['username'] === $user && $u['active'] && password_verify($password,$u['hash'])) {
            if (!in_array($u['role'],self::ROLES,true)) { $role=$this->store->get('role',$u['role']); if (!$role || !$role['active']) return null; $u['role_version']=$role['version']; }
            return $u;
        }
        return null;
    }
    private static function integer(mixed $v, int $min, int $max): int {
        if (filter_var($v,FILTER_VALIDATE_INT) === false || (int)$v < $min || (int)$v > $max) throw new OperacionesError('Cantidad o importe fuera de rango.');
        return (int)$v;
    }
    private static function text(mixed $v, int $max=255): string {
        if (!is_string($v) || mb_strlen(trim($v)) > $max) throw new OperacionesError('Texto no válido o demasiado largo.');
        return trim($v);
    }
    public static function cents(string $value): int {
        if (!preg_match('/^\d{1,7}(?:[.,]\d{1,2})?$/D',trim($value))) throw new OperacionesError('Introduce un importe con hasta dos decimales.');
        [$whole,$decimal] = array_pad(explode('.',str_replace(',','.',trim($value))),2,'');
        return (int)$whole*100 + (int)str_pad($decimal,2,'0');
    }
    public function catalog(): array {
        $rows = $this->store->db->query('SELECT id,nombre,descripcion,precio,categoria,imagen FROM productos ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
        $out=[];
        foreach ($rows as $r) {
            $meta = $this->store->get('product',(string)$r['id']) ?? [];
            $out[] = array_merge(['available'=>true,'station'=>'cocina','ingredients'=>'','allergens'=>[], 'reviewed'=>false,
                'portion'=>'','tags'=>[], 'groups'=>[], 'recipe'=>[], 'glossary'=>[], 'translations'=>[], 'recommend'=>[], 'prep_minutes'=>15],
                $meta,['id'=>(string)$r['id'],'name'=>html_entity_decode($r['nombre'],ENT_QUOTES,'UTF-8'),
                'description'=>html_entity_decode($r['descripcion'],ENT_QUOTES,'UTF-8'),'price'=>self::cents((string)$r['precio']),
                'category'=>$r['categoria'],'image'=>$r['imagen'] ?? '']);
        }
        return $out;
    }
    private function product(string $id): array {
        foreach ($this->catalog() as $p) if ($p['id'] === $id) return $p;
        throw new OperacionesError('Producto no disponible.',404);
    }
    private function member(string $token, bool $closedAllowed=false): array {
        $m = $this->store->get('member',hash('sha256',$token));
        if (!$m) throw new OperacionesError('Escanea el QR de una mesa activa.',401);
        $s = $this->required('service',$m['service']);
        if ((!$closedAllowed && ($s['closed'] || time()>($s['expires'] ?? PHP_INT_MAX))) || time() > $m['expires']) throw new OperacionesError('El servicio ha terminado. Escanea un QR vigente.',403);
        return [$m,$s];
    }
    private function openService(string $id): array {
        $s=$this->required('service',$id); if ($s['closed']) throw new OperacionesError('La cuenta está cerrada.',409); return $s;
    }
    private function total(array $s): int {
        return max(0,array_sum(array_map(fn($l)=>$l['state']==='cancelado'?0:$l['unit_price']*$l['quantity'],$s['lines'])) - $s['discount']);
    }
    public function balance(array $s): array {
        $total=$this->total($s); $paid=array_sum(array_column($s['payments'],'amount'));
        return ['total'=>$total,'paid'=>$paid,'due'=>$total-$paid];
    }
    public function execute(string $command, array $p, ?array $actor, string $key, string $token='', string $client=''): array {
        if (!preg_match('/^[a-zA-Z0-9_-]{16,64}$/D',$key)) throw new OperacionesError('Identificador de operación no válido.');
        if (isset(self::PERMISSIONS[$command])) {
            if (!$actor || !in_array($actor['role'],self::PERMISSIONS[$command],true)) throw new OperacionesError('No tienes permiso para esta acción.',403);
        } elseif (!in_array($command,['join','cart.set','order.send','notice.create','feedback','pickup.create','event'],true)) throw new OperacionesError('Acción desconocida.',404);
        $scope=$actor ? 'staff:'.$actor['id'] : 'guest:'.hash('sha256',$client ?: $token);
        $hash=hash('sha256',json_encode([$command,$p],JSON_THROW_ON_ERROR));
        return $this->store->transaction(function() use($command,$p,$actor,$key,$token,$scope,$hash) {
            $old=$this->store->request($scope,$key);
            if ($old) {
                if (!hash_equals($old['fingerprint'],$hash)) throw new OperacionesError('Este intento ya se utilizó con otros datos.',409);
                return json_decode($old['response'],true,512,JSON_THROW_ON_ERROR);
            }
            $result=$this->command($command,$p,$actor,$token,$key);
            $this->store->remember($scope,$key,$hash,$result);
            $this->store->audit($actor['id'] ?? 'cliente',$command,(string)($result['id'] ?? ''),['request'=>$key]);
            return $result;
        });
    }
    private function command(string $cmd, array $p, ?array $a, string $token, string $request): array {
        switch ($cmd) {
        case 'role.save':
            $id=self::text($p['id'] ?? '') ?: self::id(); $old=$this->store->get('role',$id);
            if ($old && (int)($p['version'] ?? 0)!==$old['version']) throw new OperacionesError('El rol cambió. Actualiza antes de editarlo.',409);
            $name=self::text($p['name'] ?? '',80); $base=$p['base'] ?? '';
            if (!$name || !in_array($base,self::ROLES,true)) throw new OperacionesError('Nombre o perfil de permisos no válido.');
            $v=['name'=>$name,'base'=>$base,'active'=>(bool)($p['active'] ?? true)];
            $this->store->audit($a['id'],'role.permissions',$id,['before'=>$old,'after'=>$v]);
            $this->store->put('role',$id,$v); return ['id'=>$id];
        case 'staff.save':
            $id=self::text($p['id'] ?? '') ?: self::id(); $old=$this->store->get('staff',$id);
            $username=self::text($p['username'] ?? '',80); $name=self::text($p['name'] ?? '',80); $role=$p['role'] ?? '';
            $customRole=$this->store->get('role',(string)$role);
            if (!preg_match('/^[a-zA-Z0-9_.-]{3,80}$/D',$username) || $name==='' || (!in_array($role,self::ROLES,true) && !($customRole['active'] ?? false))) throw new OperacionesError('Usuario, nombre o rol no válido.');
            foreach ($this->store->all('staff') as $u) if ($u['id']!==$id && $u['username']===$username) throw new OperacionesError('El usuario ya existe.',409);
            $password=$p['password'] ?? ''; $hash=$old['hash'] ?? '';
            if ($password!=='') { if (!is_string($password) || strlen($password)<12 || strlen($password)>200) throw new OperacionesError('La contraseña necesita entre 12 y 200 caracteres.'); $hash=password_hash($password,PASSWORD_DEFAULT); }
            if (!$hash) throw new OperacionesError('Introduce una contraseña inicial.');
            $u=$this->store->put('staff',$id,['username'=>$username,'name'=>$name,'role'=>$role,'hash'=>$hash,'active'=>(bool)($p['active'] ?? true),'auth_version'=>($old['auth_version'] ?? 0)+1]);
            $this->store->audit($a['id'],'staff.permissions',$id,['before'=>$old?['role'=>$old['role'],'active'=>$old['active']]:null,'after'=>['role'=>$role,'active'=>$u['active']]]);
            return ['id'=>$id];
        case 'settings.save':
            $v=['open'=>(bool)($p['open'] ?? true),'station_limit'=>self::integer($p['station_limit'] ?? 12,1,500),'reward_points'=>self::integer($p['reward_points'] ?? 100,1,100000),'reward_cents'=>self::integer($p['reward_cents'] ?? 200,1,100000)];
            $v['hours']=$p['hours'] ?? $this->settings()['hours']; $v['closed_dates']=$p['closed_dates'] ?? $this->settings()['closed_dates'];
            if (!is_array($v['hours']) || !is_array($v['closed_dates'])) throw new OperacionesError('Horarios no válidos.');
            foreach ($v['hours'] as $h) {
                self::integer($h['day'] ?? 0,1,7);
                foreach (['start','end'] as $part) if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D',$h[$part] ?? '')) throw new OperacionesError('Hora no válida.');
                if ($h['start']===$h['end']) throw new OperacionesError('La apertura y cierre no pueden coincidir.');
            }
            foreach ($v['closed_dates'] as $date) if (!is_string($date) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D',$date,$d) || !checkdate((int)$d[2],(int)$d[3],(int)$d[1])) throw new OperacionesError('Fecha de cierre no válida.');
            $this->store->put('settings','business',$v); return ['id'=>'business'];
        case 'product.save':
            $id=(string)self::integer($p['id'] ?? 0,1,2147483647); $this->product($id);
            $old=$this->store->get('product',$id); if ((int)($p['version'] ?? 0)!==($old['version'] ?? 0)) throw new OperacionesError('El producto cambió. Actualiza antes de guardar.',409);
            $v=$this->validateProduct($p); $v['reviewer']=$a['name']; $v['reviewed_at']=gmdate('c');
            $this->store->audit($a['id'],'product.metadata',$id,['before'=>$old,'after'=>$v]);
            $this->store->put('product',$id,$v); return ['id'=>$id];
        case 'stock.save':
            $id=self::text($p['id'] ?? '') ?: self::id(); $old=$this->store->get('stock',$id);
            if ($old && (int)($p['version'] ?? 0)!==$old['version']) throw new OperacionesError('El ingrediente cambió.',409);
            $v=['name'=>self::text($p['name'] ?? '',100),'unit'=>self::text($p['unit'] ?? '',30), 'quantity'=>$old['quantity'] ?? 0,
                'pack_units'=>self::integer($p['pack_units'] ?? 1,1,100000000),'pack_cost'=>self::integer($p['pack_cost'] ?? 0,0,100000000),'cost_at'=>gmdate('c')];
            if (!$v['name'] || !$v['unit']) throw new OperacionesError('Indica ingrediente y unidad base.');
            if ($old && $old['unit']!==$v['unit'] && $old['quantity']!==0) throw new OperacionesError('No cambies la unidad base con existencias. Crea otro ingrediente o concilia primero el inventario.');
            $this->store->audit($a['id'],'stock.cost',$id,['before'=>$old,'after'=>$v]);
            $this->store->put('stock',$id,$v); return ['id'=>$id];
        case 'stock.adjust':
            $v=$this->required('stock',(string)($p['id'] ?? '')); $delta=self::integer($p['delta'] ?? 0,-100000000,100000000);
            $reason=self::text($p['reason'] ?? ''); if ($reason==='') throw new OperacionesError('Indica el motivo del ajuste o merma.');
            if ($v['quantity']+$delta<0) throw new OperacionesError('El ajuste dejaría existencias negativas.');
            $v['quantity']+=$delta; $this->store->put('stock',$v['id'],$v);
            $this->store->audit($a['id'],'stock.movement',$v['id'],['delta'=>$delta,'reason'=>$reason]); return ['id'=>$v['id']];
        case 'service.open':
            $mesa=self::integer($p['table'] ?? 0,1,2147483647);
            $q=$this->store->db->prepare('SELECT numero FROM mesas WHERE id=?'); $q->execute([$mesa]); $number=$q->fetchColumn();
            if ($number===false) throw new OperacionesError('Mesa inexistente.',404);
            foreach ($this->store->all('service') as $s) if (!$s['closed'] && $s['table']===$mesa) throw new OperacionesError('La mesa ya tiene servicio.',409);
            $q=$this->store->db->prepare('SELECT COUNT(*) FROM pedidos_mesas WHERE mesa_id=?'); $q->execute([$mesa]);
            if ((int)$q->fetchColumn()>0) throw new OperacionesError('Cierra primero la cuenta anterior en la caja clásica.',409);
            $secret=bin2hex(random_bytes(32)); $id=self::id(); $s=$this->newService($mesa,'Mesa '.$number,'mesa'); $s['invite']=hash('sha256',$secret);
            $this->store->put('service',$id,$s); return ['id'=>$id,'invite'=>$secret];
        case 'service.rotate':
            $s=$this->openService((string)($p['id'] ?? '')); $secret=bin2hex(random_bytes(32)); $s['invite']=hash('sha256',$secret);
            $this->store->put('service',$s['id'],$s); return ['id'=>$s['id'],'invite'=>$secret];
        case 'join':
            $invite=self::text($p['invite'] ?? '',64); $s=null;
            foreach ($this->store->all('service') as $candidate) if (!$candidate['closed'] && time()<($candidate['expires'] ?? PHP_INT_MAX) && hash_equals($candidate['invite'],hash('sha256',$invite))) { $s=$candidate; break; }
            if (!$s) throw new OperacionesError('QR caducado. Solicita al personal el QR vigente.',403);
            $secret=bin2hex(random_bytes(32)); $member=hash('sha256',$secret);
            $alias=self::text($p['alias'] ?? 'Comensal',40) ?: 'Comensal';
            $this->store->put('member',$member,['service'=>$s['id'],'alias'=>$alias,'expires'=>time()+86400]);
            return ['id'=>$s['id'],'token'=>$secret];
        case 'cart.set':
            [$m,$s]=$this->member($token); $this->version($s,$p);
            $lineId=self::text($p['line'] ?? '') ?: self::id(); $old=$s['cart'][$lineId] ?? null;
            if ($old && $old['owner']!==$m['id']) throw new OperacionesError('Solo puedes editar tu selección.',403);
            $qty=self::integer($p['quantity'] ?? 1,0,99);
            if ($qty===0) unset($s['cart'][$lineId]);
            else {
                $line=$this->configuredLine((string)($p['product'] ?? ''),$qty,$p['options'] ?? [],self::text($p['note'] ?? ''));
                $line['owner']=$m['id']; $line['alias']=$m['alias']; $line['shared']=(bool)($p['shared'] ?? false);
                $s['cart'][$lineId]=$line;
                $this->metric($line['product'],'adds',1);
            }
            $this->store->put('service',$s['id'],$s); return ['id'=>$lineId];
        case 'order.send':
            [$m,$s]=$this->member($token); $this->version($s,$p);
            if (!$s['cart']) throw new OperacionesError('La selección está vacía.');
            if (!$this->accepting()) throw new OperacionesError('Ahora no se admiten pedidos. Consulta el horario o al personal.');
            $order=self::id(); $lines=[];
            foreach ($s['cart'] as $l) {
                $fresh=$this->configuredLine($l['product'],$l['quantity'],$l['options'],$l['note']);
                if ($fresh['unit_price']!==$l['unit_price'] || $fresh['name']!==$l['name'] || $fresh['catalog_fingerprint']!==$l['catalog_fingerprint']) throw new OperacionesError('La carta cambió. Revisa la selección antes de enviar.',409);
                $line=array_merge($l,$fresh,['id'=>self::id(),'order'=>$order,'state'=>'recibido','created'=>gmdate('c'),'history'=>[['state'=>'recibido','by'=>'cliente','at'=>gmdate('c')]]]);
                $this->consume($line,1); $lines[]=$line; $this->metric($line['product'],'ordered',$line['quantity']);
            }
            $s['lines']=array_merge($s['lines'],$lines); $s['cart']=[]; $s['order_version']++;
            $this->store->put('service',$s['id'],$s); return ['id'=>$order,'message'=>'Pedido recibido.'];
        case 'line.state':
            $s=$this->openService((string)($p['service'] ?? '')); $this->version($s,$p);
            if ($s['type']==='recogida' && $s['pickup_state']==='solicitado') throw new OperacionesError('Acepta primero la solicitud de recogida.');
            $i=$this->lineIndex($s,(string)($p['line'] ?? '')); $l=$s['lines'][$i]; $next=$p['state'] ?? '';
            $allowed=['recibido'=>'preparando','preparando'=>'listo','listo'=>'servido'];
            if (($allowed[$l['state']] ?? '')!==$next) throw new OperacionesError('Transición de preparación no válida.',409);
            if (in_array($a['role'],['cocina','barra'],true) && ($a['role']!==$l['station'] || $next==='servido')) throw new OperacionesError('Acción de otra estación o de sala.',403);
            if ($a['role']==='sala' && $next!=='servido') throw new OperacionesError('La preparación corresponde a cocina o barra.',403);
            $s['lines'][$i]['state']=$next; $s['lines'][$i]['history'][]=['state'=>$next,'by'=>$a['id'],'at'=>gmdate('c')];
            $this->store->put('service',$s['id'],$s); return ['id'=>$l['id']];
        case 'line.cancel':
            $s=$this->openService((string)($p['service'] ?? '')); $this->version($s,$p); $i=$this->lineIndex($s,(string)($p['line'] ?? '')); $l=$s['lines'][$i];
            $reason=self::text($p['reason'] ?? ''); if (!$reason || $l['state']==='cancelado') throw new OperacionesError('Indica motivo de anulación.');
            if ($l['state']!=='recibido' && !in_array($p['disposition'] ?? '',['merma','reponer'],true)) throw new OperacionesError('Indica si lo elaborado es merma o se puede reponer.');
            $s['lines'][$i]['state']='cancelado';
            if ($this->balance($s)['due']<0) throw new OperacionesError('Devuelve primero el exceso cobrado.',409);
            if ($l['state']==='recibido' || ($p['disposition'] ?? '')==='reponer') $this->consume($l,-1);
            $s['lines'][$i]['history'][]=['state'=>'cancelado','by'=>$a['id'],'at'=>gmdate('c'),'reason'=>$reason,'disposition'=>$p['disposition'] ?? 'reponer'];
            $s['order_version']++; $this->store->put('service',$s['id'],$s); return ['id'=>$l['id']];
        case 'notice.create':
            [$m,$s]=$this->member($token); $type=$p['type'] ?? '';
            if (!in_array($type,['atencion','cuenta'],true)) throw new OperacionesError('Aviso no válido.');
            foreach ($this->store->all('notice') as $n) if ($n['service']===$s['id'] && $n['type']===$type && in_array($n['state'],['solicitado','recibido'],true)) return ['id'=>$n['id']];
            $id=self::id(); $this->store->put('notice',$id,['service'=>$s['id'],'label'=>$s['label'],'type'=>$type,'state'=>'solicitado','created'=>gmdate('c'),'history'=>[]]); return ['id'=>$id];
        case 'notice.state':
            $n=$this->required('notice',(string)($p['id'] ?? '')); $next=$p['state'] ?? '';
            if (($n['state']==='solicitado' && !in_array($next,['recibido','rechazado'],true)) || ($n['state']==='recibido' && !in_array($next,['resuelto','rechazado'],true)) || in_array($n['state'],['resuelto','rechazado'],true)) throw new OperacionesError('Estado de aviso no válido.',409);
            $reason=self::text($p['reason'] ?? ''); if ($next==='rechazado' && !$reason) throw new OperacionesError('Indica el motivo del rechazo.');
            $n['state']=$next; $n['history'][]=['state'=>$next,'by'=>$a['id'],'at'=>gmdate('c'),'reason'=>$reason]; $this->store->put('notice',$n['id'],$n); return ['id'=>$n['id']];
        case 'pay': return $this->pay($p,$a,$request);
        case 'refund': return $this->refund($p,$a,$request);
        case 'customer.create':
            if (($p['consent'] ?? false)!==true) throw new OperacionesError('La adhesión al programa debe ser voluntaria.');
            $secret=bin2hex(random_bytes(24)); $id=hash('sha256',$secret);
            $this->store->put('customer',$id,['name'=>self::text($p['name'] ?? '',80),'points'=>0,'consent_at'=>gmdate('c')]); return ['id'=>$id,'card'=>$secret];
        case 'reward.redeem':
            $s=$this->openService((string)($p['service'] ?? '')); $this->version($s,$p);
            if ($s['discount']>0) throw new OperacionesError('La cuenta ya tiene recompensa.');
            $c=$this->required('customer',hash('sha256',(string)($p['card'] ?? ''))); $settings=$this->settings();
            if ($c['points']<$settings['reward_points'] || $this->balance($s)['due']<$settings['reward_cents']) throw new OperacionesError('Puntos o saldo insuficientes.');
            $c['points']-=$settings['reward_points']; $s['discount']=$settings['reward_cents']; $s['reward']=['customer'=>$c['id'],'points'=>$settings['reward_points']]; $s['order_version']++;
            $this->store->put('customer',$c['id'],$c); $this->store->put('service',$s['id'],$s); return ['id'=>$s['id']];
        case 'slot.save':
            $id=self::text($p['id'] ?? '') ?: self::id();
            $date=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',(string)($p['at'] ?? ''),new DateTimeZone('Europe/Madrid'));
            if (!$date || $date->format('Y-m-d\TH:i')!==($p['at'] ?? '') || $date->getTimestamp()<time()+900) throw new OperacionesError('Elige una franja futura con al menos 15 minutos de antelación.');
            $this->store->put('slot',$id,['at'=>$date->getTimestamp(),'capacity'=>self::integer($p['capacity'] ?? 1,1,100),'enabled'=>(bool)($p['enabled'] ?? true)]); return ['id'=>$id];
        case 'pickup.create': return $this->pickup($p,$token);
        case 'pickup.state':
            $s=$this->required('service',(string)($p['id'] ?? '')); $this->version($s,$p);
            if ($s['type']!=='recogida') throw new OperacionesError('No es una recogida.');
            $next=$p['state'] ?? ''; $allowed=['solicitado'=>['aceptado','cancelado'],'aceptado'=>['listo','cancelado'],'listo'=>['recogido','no_presentado']];
            if (!in_array($next,$allowed[$s['pickup_state']] ?? [],true)) throw new OperacionesError('Transición de recogida no válida.',409);
            if ($next==='listo' && array_filter($s['lines'],fn($l)=>!in_array($l['state'],['listo','servido','cancelado'],true))) throw new OperacionesError('Cocina debe marcar primero las líneas listas.');
            if ($next==='recogido' && $this->balance($s)['due']!==0) throw new OperacionesError('Registra el pago antes de entregar.');
            if (in_array($next,['cancelado','no_presentado'],true)) {
                if ($this->balance($s)['paid']!==0) throw new OperacionesError('Devuelve los cobros antes de cancelar.');
                $reason=self::text($p['reason'] ?? ''); if (!$reason) throw new OperacionesError('Indica el motivo.');
                foreach ($s['lines'] as &$l) { if ($l['state']==='recibido') $this->consume($l,-1); $l['state']='cancelado'; } unset($l);
                $s['closed']=true;
            }
            if ($next==='recogido') $s['closed']=true;
            $s['pickup_state']=$next; $s['pickup_history'][]=['state'=>$next,'at'=>gmdate('c'),'by'=>$a['id']];
            $this->store->put('service',$s['id'],$s); return ['id'=>$s['id']];
        case 'feedback':
            [$m,$s]=$this->member($token,true); $id=$s['id'].':'.substr($m['id'],0,24);
            if ($this->store->get('feedback',$id)) throw new OperacionesError('Ya has enviado tu valoración.',409);
            $v=['service'=>$s['id'],'food'=>self::integer($p['food'] ?? 0,1,5),'attention'=>self::integer($p['attention'] ?? 0,1,5),'comment'=>self::text($p['comment'] ?? '',500),'help'=>(bool)($p['help'] ?? false),'created'=>gmdate('c')];
            $this->store->put('feedback',$id,$v);
            if ($v['help'] && !$s['closed']) $this->store->put('notice',self::id(),['service'=>$s['id'],'label'=>$s['label'],'type'=>'incidencia','state'=>'solicitado','created'=>gmdate('c'),'history'=>[]]);
            return ['id'=>$id,'message'=>$s['closed']?'Gracias por tu valoración.':'Gracias. Si has solicitado ayuda, el personal recibirá un aviso.'];
        case 'event':
            $product=(string)($p['product'] ?? ''); $this->product($product); $this->metric($product,'views',1); return ['id'=>$product];
        }
        throw new OperacionesError('Acción no disponible.',404);
    }
    public function settings(): array { return array_merge(['open'=>true,'station_limit'=>12,'reward_points'=>100,'reward_cents'=>200,'hours'=>[],'closed_dates'=>[]],$this->store->get('settings','business') ?? []); }
    public function accepting(?int $at=null): bool {
        $settings=$this->settings(); if (!$settings['open']) return false;
        $now=(new DateTimeImmutable('@'.($at ?? time())))->setTimezone(new DateTimeZone('Europe/Madrid'));
        if (in_array($now->format('Y-m-d'),$settings['closed_dates'],true)) return false;
        if (!$settings['hours']) return true; // Sin horarios configurados rige la pausa manual.
        $day=(int)$now->format('N'); $clock=$now->format('H:i'); $previous=$day===1?7:$day-1;
        foreach ($settings['hours'] as $h) {
            if ($h['end']>$h['start'] && $h['day']===$day && $clock>=$h['start'] && $clock<$h['end']) return true;
            if ($h['end']<$h['start'] && (($h['day']===$day && $clock>=$h['start']) || ($h['day']===$previous && $clock<$h['end']))) return true;
        }
        return false;
    }
    private function version(array $entity,array $p): void { if (($p['version'] ?? null)!==$entity['version']) throw new OperacionesError('Otra persona ha actualizado estos datos. Revisa y vuelve a intentarlo.',409); }
    private function newService(int $mesa,string $label,string $type): array { return ['table'=>$mesa,'label'=>$label,'type'=>$type,'closed'=>false,'invite'=>'','cart'=>[],'lines'=>[],'payments'=>[],'discount'=>0,'order_version'=>0,'created'=>gmdate('c'),'expires'=>time()+57600,'reward'=>null,'earned'=>null,'metrics_recorded'=>false]; }
    private function lineIndex(array $s,string $id): int { foreach ($s['lines'] as $i=>$l) if ($l['id']===$id) return $i; throw new OperacionesError('Línea inexistente.',404); }
    private function metric(string $product,string $event,int $amount): void {
        $day=(new DateTimeImmutable('now',new DateTimeZone('Europe/Madrid')))->format('Y-m-d');
        $id=$day.':'.$product; $v=$this->store->get('metric',$id) ?? ['product'=>$product,'date'=>$day,'views'=>0,'adds'=>0,'ordered'=>0,'paid'=>0];
        $v[$event]+=$amount; $this->store->put('metric',$id,$v);
    }
    private function validateProduct(array $p): array {
        $station=$p['station'] ?? 'cocina'; if (!in_array($station,['cocina','barra'],true)) throw new OperacionesError('Estación no válida.');
        $v=['available'=>(bool)($p['available'] ?? true),'station'=>$station,'ingredients'=>self::text($p['ingredients'] ?? '',3000),'editorial_description'=>self::text($p['editorial_description'] ?? '',3000),'portion'=>self::text($p['portion'] ?? '',200),'reviewed'=>(bool)($p['reviewed'] ?? false),'prep_minutes'=>self::integer($p['prep_minutes'] ?? 15,1,240)];
        $v['references']=$p['references'] ?? [];
        if (!is_array($v['references'])) throw new OperacionesError('Referencias no válidas.');
        foreach ($v['references'] as $url) if (!is_string($url) || !filter_var($url,FILTER_VALIDATE_URL) || !in_array(parse_url($url,PHP_URL_SCHEME),['https','http'],true)) throw new OperacionesError('Enlace de referencia no válido.');
        foreach (['allergens','tags','groups','recipe','glossary','recommend','translations'] as $field) { if (!is_array($p[$field] ?? [])) throw new OperacionesError('Estructura de catálogo no válida.'); $v[$field]=$p[$field] ?? []; }
        if (array_diff($v['tags'],['vegetariano','picante','compartir','recogida'])) throw new OperacionesError('Etiqueta no válida.');
        foreach ($v['allergens'] as $allergen) self::text($allergen,80);
        $seen=[];
        foreach ($v['groups'] as $g) {
            $gid=self::text($g['id'] ?? '',40); if (!$gid || isset($seen[$gid])) throw new OperacionesError('Grupo de opciones duplicado o vacío.'); $seen[$gid]=true;
            self::text($g['name'] ?? '',100); $min=self::integer($g['min'] ?? 0,0,20); $max=self::integer($g['max'] ?? 1,$min,20);
            if (!is_array($g['values'] ?? null) || count($g['values'])<$max) throw new OperacionesError('Límites de opciones incompatibles.');
            $options=[]; foreach ($g['values'] as $o) { $oid=self::text($o['id'] ?? '',40); if (!$oid || isset($options[$oid])) throw new OperacionesError('Opción duplicada.'); $options[$oid]=true; self::text($o['name'] ?? '',100); self::integer($o['cents'] ?? 0,0,100000); }
        }
        foreach ($v['recipe'] as $r) { $this->required('stock',(string)($r['stock'] ?? '')); self::integer($r['units'] ?? 0,1,10000000); }
        foreach ($v['recommend'] as $id) $this->product((string)$id);
        foreach ($v['glossary'] as $g) { if (!is_array($g)) throw new OperacionesError('Explicación no válida.'); self::text($g['term'] ?? '',80); self::text($g['text'] ?? '',1500); }
        foreach ($v['translations'] as $lang=>$t) { if ($lang!=='en' || !is_array($t)) throw new OperacionesError('Traducción no válida.'); self::text($t['name'] ?? '',100); self::text($t['description'] ?? '',3000); }
        return $v;
    }
    private function configuredLine(string $id,int $qty,array $selected,string $note): array {
        $p=$this->product($id); if (!$p['available']) throw new OperacionesError('Este producto está agotado.');
        $price=$p['price']; $options=[]; $known=[];
        foreach ($p['groups'] as $g) {
            $known[]=$g['id']; $choices=$selected[$g['id']] ?? [];
            if (!is_array($choices) || count(array_unique($choices))!==count($choices) || count($choices)<$g['min'] || count($choices)>$g['max']) throw new OperacionesError('Revisa las opciones de '.$g['name']);
            foreach ($choices as $choice) { $found=false; foreach ($g['values'] as $o) if ($o['id']===$choice && ($o['available'] ?? true)) { $price+=$o['cents']; $options[]=['group'=>$g['name'],'name'=>$o['name'],'cents'=>$o['cents']]; $found=true; break; } if (!$found) throw new OperacionesError('Opción no disponible.'); }
        }
        if (array_diff(array_keys($selected),$known)) throw new OperacionesError('Opciones desconocidas.');
        $cost=0; $complete=(bool)$p['recipe'];
        foreach ($p['recipe'] as $r) { $st=$this->required('stock',$r['stock']); $cost+=intdiv($st['pack_cost']*$r['units']+intdiv($st['pack_units'],2),$st['pack_units']); }
        // Los extras requieren coste específico antes de certificar margen completo.
        if ($options) $complete=false;
        return ['product'=>$id,'name'=>$p['name'],'quantity'=>$qty,'unit_price'=>$price,'options'=>$selected,'option_labels'=>$options,'note'=>$note,'station'=>$p['station'],'recipe'=>$p['recipe'],'unit_cost'=>$cost,'cost_complete'=>$complete,'allergens'=>$p['allergens'],'portion'=>$p['portion'],'catalog_fingerprint'=>hash('sha256',json_encode($p,JSON_THROW_ON_ERROR))];
    }
    private function consume(array $line,int $direction): void {
        foreach ($line['recipe'] as $r) {
            $st=$this->required('stock',$r['stock']); $delta=$r['units']*$line['quantity']*$direction;
            if ($direction>0 && $st['quantity']<$delta) throw new OperacionesError('No hay existencias suficientes para '.$line['name']);
            $st['quantity']-=$delta; $this->store->put('stock',$st['id'],$st);
            $this->store->audit('sistema',$direction>0?'stock.reserva':'stock.reposicion',$st['id'],['delta'=>-$delta,'line'=>$line['id'] ?? '', 'product'=>$line['product']]);
        }
    }
    private function pay(array $p,array $a,string $request): array {
        $s=$this->openService((string)($p['service'] ?? '')); $this->version($s,$p);
        if (isset($p['order_version']) && $p['order_version']!==$s['order_version']) throw new OperacionesError('El ticket ha cambiado.',409);
        $balance=$this->balance($s); $amount=self::integer($p['amount'] ?? 0,0,100000000);
        if ($balance['due']===0 && count($s['payments'])>0) throw new OperacionesError('El pago ya está registrado.',409);
        if ($s['type']==='mesa' && $amount===$balance['due'] && array_filter($s['lines'],fn($l)=>!in_array($l['state'],['servido','cancelado'],true))) throw new OperacionesError('Confirma que todos los platos están servidos antes de cerrar la mesa.');
        if (!in_array($p['method'] ?? '',['efectivo','tarjeta'],true) || $amount>$balance['due'] || ($amount===0 && $balance['due']!==0)) throw new OperacionesError('Importe o método de cobro no válido.');
        $allocation=[];
        if (!empty($p['lines'])) {
            if ($s['discount']>0) throw new OperacionesError('Con recompensa utiliza reparto por importes.');
            $expected=0; foreach ($p['lines'] as $id=>$qty) {
                $i=$this->lineIndex($s,(string)$id); $l=$s['lines'][$i]; $used=0;
                foreach ($s['payments'] as $payment) $used+=(int)($payment['lines'][$id] ?? 0);
                $qty=self::integer($qty,1,99); if ($l['state']==='cancelado' || $used+$qty>$l['quantity']) throw new OperacionesError('Ese producto ya está asignado o anulado.',409);
                $expected+=$l['unit_price']*$qty; $allocation[$id]=$qty;
            }
            // No mezclar asignación por productos con importes previos sin asignación.
            foreach ($s['payments'] as $payment) if ($payment['amount']!==0 && empty($payment['lines'])) throw new OperacionesError('Hay pagos por importe. Continúa repartiendo por importe.');
            if ($expected!==$amount) throw new OperacionesError('El importe no coincide con los productos.');
        }
        if (isset($p['people'])) { $people=self::integer($p['people'],1,50); $part=self::integer($p['part'] ?? 1,1,$people); $expected=intdiv($balance['due'],$people)+($part<=$balance['due']%$people?1:0); if ($amount!==$expected) throw new OperacionesError('Revisa el reparto y los céntimos restantes.'); }
        $id=self::id(); $s['payments'][]=['id'=>$id,'request'=>$request,'amount'=>$amount,'method'=>$p['method'],'by'=>$a['id'],'at'=>gmdate('c'),'lines'=>$allocation];
        if ($this->balance($s)['due']===0) {
            if ($s['type']==='mesa') { $s['closed']=true; $s['closed_at']=gmdate('c'); }
            if (!empty($p['card'])) { $c=$this->required('customer',hash('sha256',(string)$p['card'])); if ($s['earned'] && $s['earned']['customer']!==$c['id']) throw new OperacionesError('La cuenta ya tiene otra tarjeta de fidelización.'); $earned=intdiv($this->total($s),100); $c['points']+=$earned-($s['earned']['points'] ?? 0); $s['earned']=['customer'=>$c['id'],'points'=>$earned]; $this->store->put('customer',$c['id'],$c); }
            if (!($s['metrics_recorded'] ?? false)) foreach ($s['lines'] as $l) if ($l['state']!=='cancelado') $this->metric($l['product'],'paid',$l['quantity']);
            $s['metrics_recorded']=true;
        }
        $this->store->put('service',$s['id'],$s); return ['id'=>$id,'balance'=>$this->balance($s)];
    }
    private function refund(array $p,array $a,string $request): array {
        $s=$this->required('service',(string)($p['service'] ?? '')); $this->version($s,$p);
        $amount=self::integer($p['amount'] ?? 0,1,100000000); $reason=self::text($p['reason'] ?? '');
        if (!$reason || $amount>$this->balance($s)['paid'] || !in_array($p['method'] ?? '',['efectivo','tarjeta'],true)) throw new OperacionesError('Revisa importe, método y motivo de devolución.');
        $id=self::id(); $s['payments'][]=['id'=>$id,'request'=>$request,'amount'=>-$amount,'method'=>$p['method'],'by'=>$a['id'],'at'=>gmdate('c'),'reason'=>$reason,'lines'=>[]];
        if ($s['earned']) { $c=$this->required('customer',$s['earned']['customer']); $earned=intdiv($this->balance($s)['paid'],100); $c['points']+=$earned-$s['earned']['points']; $s['earned']['points']=$earned; $this->store->put('customer',$c['id'],$c); }
        if ($this->balance($s)['paid']===0 && $s['reward']) { $c=$this->required('customer',$s['reward']['customer']); $c['points']+=$s['reward']['points']; $s['reward']=null; $s['discount']=0; $this->store->put('customer',$c['id'],$c); }
        $this->store->put('service',$s['id'],$s); return ['id'=>$id,'balance'=>$this->balance($s)];
    }
    private function pickup(array $p,string $token): array {
        $slot=$this->required('slot',(string)($p['slot'] ?? ''));
        if (!$slot['enabled'] || $slot['at']<time()+900 || !$this->accepting() || !$this->accepting($slot['at'])) throw new OperacionesError('La franja ya no admite pedidos.');
        $used=0; foreach ($this->store->all('service') as $s) if ($s['type']==='recogida' && $s['slot']===$slot['id'] && !in_array($s['pickup_state'],['cancelado','no_presentado'],true)) $used++;
        if ($used>=$slot['capacity']) throw new OperacionesError('La franja está completa.',409);
        $name=self::text($p['name'] ?? '',80); if (!$name || !is_array($p['items'] ?? null) || count($p['items'])<1 || count($p['items'])>20) throw new OperacionesError('Revisa nombre y productos.');
        $s=$this->newService(0,'Recogida · '.$name,'recogida'); $s['slot']=$slot['id']; $s['pickup_at']=$slot['at']; $s['pickup_state']='solicitado'; $s['pickup_history']=[];
        $order=self::id();
        foreach ($p['items'] as $item) {
            $product=$this->product((string)$item['product']); if (!in_array('recogida',$product['tags'],true)) throw new OperacionesError('Producto no habilitado para recogida.');
            $l=$this->configuredLine($product['id'],self::integer($item['quantity'] ?? 1,1,99),$item['options'] ?? [],self::text($item['note'] ?? ''));
            $l=array_merge($l,['id'=>self::id(),'order'=>$order,'state'=>'recibido','created'=>gmdate('c'),'history'=>[],'alias'=>$name,'owner'=>'recogida','shared'=>false]);
            $this->consume($l,1); $s['lines'][]=$l;
        }
        $id=self::id(); $this->store->put('service',$id,$s); $secret=bin2hex(random_bytes(32));
        $this->store->put('member',hash('sha256',$secret),['service'=>$id,'alias'=>$name,'expires'=>max(time()+86400,$slot['at']+86400)]);
        return ['id'=>$id,'token'=>$secret,'message'=>'Solicitud registrada. Espera la aceptación del local. Pago al recoger.'];
    }
    public function publicState(string $token): array {
        $out=['catalog'=>$this->catalog(),'slots'=>array_values(array_filter($this->store->all('slot'),fn($s)=>$s['enabled'] && $s['at']>time()+900 && $this->accepting($s['at']))),'open'=>$this->accepting()];
        if ($token!=='') {
            [$m,$s]=$this->member($token,true); $out['member']=['id'=>$m['id'],'alias'=>$m['alias']];
            $s['expired']=time()>($s['expires'] ?? PHP_INT_MAX);
            unset($s['payments'],$s['invite'],$s['earned'],$s['reward']);
            foreach (['lines','cart'] as $collection) foreach ($s[$collection] as &$l) {
                unset($l['recipe'],$l['unit_cost'],$l['cost_complete']);
                if (isset($l['history'])) $l['history']=array_map(fn($h)=>['state'=>$h['state'],'at'=>$h['at']],$l['history']);
            } unset($l);
            $out['service']=$s; $out['notices']=array_values(array_filter($this->store->all('notice'),fn($n)=>$n['service']===$s['id']));
        }
        $out['recommendations']=$this->recommend($out['catalog']);
        // Recetas y costes no se exponen al cliente.
        foreach ($out['catalog'] as &$p) {
            unset($p['recipe'],$p['unit_cost'],$p['reviewer'],$p['references']);
            if (!$p['reviewed']) {
                $p['ingredients']=''; $p['allergens']=[]; $p['glossary']=[];
                $p['tags']=array_values(array_diff($p['tags'],['vegetariano','picante','compartir']));
            } elseif (!empty($p['editorial_description'])) $p['description']=$p['editorial_description'];
        } unset($p);
        return $out;
    }
    private function recommend(array $catalog): array {
        $load=['cocina'=>0,'barra'=>0]; foreach ($this->store->all('service') as $s) if (!$s['closed']) foreach ($s['lines'] as $l) if (in_array($l['state'],['recibido','preparando'],true)) $load[$l['station']]+=$l['quantity'];
        $out=[]; foreach ($catalog as $p) { $choices=[]; foreach ($p['recommend'] as $id) foreach ($catalog as $candidate) if ($candidate['id']===(string)$id && $candidate['available'] && $load[$candidate['station']]<$this->settings()['station_limit']) $choices[]=$candidate['id']; $out[$p['id']]=array_slice($choices,0,1); } return $out;
    }
    public function adminState(array $actor): array {
        $services=$this->store->all('service');
        foreach ($services as &$s) {
            unset($s['invite']); $s['balance']=$this->balance($s);
            if (in_array($actor['role'],['cocina','barra'],true)) {
                $s['lines']=array_values(array_filter($s['lines'],fn($l)=>$l['station']===$actor['role']));
                foreach ($s['lines'] as &$l) unset($l['unit_price'],$l['unit_cost'],$l['cost_complete']); unset($l);
                unset($s['payments'],$s['balance'],$s['cart'],$s['earned'],$s['reward'],$s['discount']);
            }
        } unset($s);
        if (in_array($actor['role'],['cocina','barra'],true)) $services=array_values(array_filter($services,fn($s)=>!$s['closed'] && count($s['lines'])>0));
        $out=['actor'=>$actor,'services'=>$services,'settings'=>$this->settings()];
        if (!in_array($actor['role'],['cocina','barra'],true)) { $out['notices']=$this->store->all('notice'); $out['tables']=$this->store->db->query('SELECT id,numero FROM mesas ORDER BY numero')->fetchAll(PDO::FETCH_ASSOC); }
        if ($actor['role']==='gerente') {
            $out['catalog']=$this->catalog();
            $drafts=require __DIR__.'/../../config/catalogo_borradores.php';
            foreach ($out['catalog'] as &$product) if (isset($drafts[$product['id']]) && $drafts[$product['id']]['catalog_name']===$product['name']) $product['draft']=$drafts[$product['id']]; unset($product);
            $out['stock']=$this->store->all('stock'); $out['slots']=$this->store->all('slot'); $out['feedback']=$this->store->all('feedback');
            $out['staff']=array_map(function($u){unset($u['hash']);return $u;},$this->store->all('staff'));
            $out['roles']=$this->store->all('role');
            $out['metrics']=$this->store->all('metric'); $out['report']=$this->report();
            $out['audit']=$this->store->db->query('SELECT actor,command,entity,created_at,detail FROM qr_audit ORDER BY created_at DESC LIMIT 100')->fetchAll(PDO::FETCH_ASSOC);
        }
        return $out;
    }
    public function report(): array {
        $days=[]; $products=[];
        foreach ($this->store->all('service') as $s) {
            foreach ($s['payments'] as $p) { $date=(new DateTimeImmutable($p['at']))->setTimezone(new DateTimeZone('Europe/Madrid'))->format('Y-m-d'); $days[$date] ??= ['efectivo'=>0,'tarjeta'=>0,'refunds'=>0]; $days[$date][$p['method']]+=$p['amount']; if ($p['amount']<0) $days[$date]['refunds']-=$p['amount']; }
            if (!$s['closed']) continue;
            foreach ($s['lines'] as $l) if ($l['state']!=='cancelado') { $v=$products[$l['product']] ?? ['name'=>$l['name'],'units'=>0,'gross'=>0,'cost'=>0,'complete'=>true]; $v['units']+=$l['quantity']; $v['gross']+=$l['quantity']*$l['unit_price']; $v['cost']+=$l['quantity']*$l['unit_cost']; $v['complete']=$v['complete'] && $l['cost_complete']; $products[$l['product']]=$v; }
        }
        return ['days'=>$days,'products'=>$products,'note'=>'Cobros netos por fecha de Madrid. Solo incluye operaciones de esta ampliación. Margen de ingredientes estimado antes de descuentos y devoluciones; no es beneficio neto.'];
    }
}
