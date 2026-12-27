# Kubernetes manifests

Regenerated manifests mirroring the docker-compose stack: an
`acake2php` pod (httpd + php-fpm sharing the `www` volume, httpd
proxying FCGI to `php-fpm:9001`, resolved to 127.0.0.1 via hostAliases, same pod; the php-fpm Service remains for other pods) and a `db` pod (MariaDB), for
`x86_64/` and `armhf/`. Images are the bake/CI images
`betothreeprod/httpd:latest`, `betothreeprod/php-fpm:latest` and
`betothreeprod/mysqldb:latest`.

No secret is committed here. Create the Secret first (values are
yours; the php-fpm entrypoint refuses to start without them):

```sh
kubectl create secret generic acake2php-secrets \
  --from-literal=MYSQL_DATABASE=Acake2php \
  --from-literal=MYSQL_USER=Acake2php \
  --from-literal=MYSQL_PASSWORD='<choose one>' \
  --from-literal=MYSQL_ROOT_PASSWORD='<choose one>' \
  --from-literal=CAKEPHP_SECURITY_SALT='<choose one>' \
  --from-literal=CAKEPHP_SECURITY_CIPHER_SEED='<choose one>' \
  --from-literal=MASTER_PASSWORD='<optional, php-cms admin>'
kubectl apply -f kubernetes/x86_64/
```

The CI Kubernetes smoke test creates the same Secret from the
repository secrets, loads the freshly built images into kind under
the `betothreeprod/*:latest` names, applies `kubernetes/x86_64/`
and checks the homepage through a port-forward.
