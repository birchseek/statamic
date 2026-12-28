# statamic.birchseek.com

A Statamic site with this add-on, and nothing else. BirchSeek delivers its articles to it.

```sh
docker build -t statamic-demo demo
docker run -p 8080:8080 -v statamic-demo:/data -e APP_KEY="base64:$(openssl rand -base64 32)" -e APP_URL=http://localhost:8080 statamic-demo
```

`/data` holds the articles, the images, the users and the settings of the add-on.
